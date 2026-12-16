<?php

namespace App\Services\Rotation;

use App\Models\EventCost;
use App\Models\EventPayback;
use App\Models\EventRoster;
use App\Models\EventRound;
use App\Models\Member;
use Illuminate\Support\Facades\DB;

/**
 * 행사 매출 계산.
 *
 * 체크인 명단(event_rosters) 전원을 결제한 사람으로 본다. (노쇼도 결제는 했으므로 매출에 넣는다)
 *  - 결제 금액: 무료(F)=0, 페이백 대상은 페이백에 기록된 결제 금액, 그 외는 플랫폼·성별 정가(얼리버드면 할인)
 *  - 플랫폼 수수료 = 결제 금액 × 그 플랫폼 수수료율(%)
 *  - 페이백 = 돌려줄(또는 돌려준) 금액. 노쇼 페이백은 돌려주지 않으므로 빼지 않는다.
 *  - 실수입 = 결제 합계 - 수수료 - 페이백, 순이익 = 실수입 - 비용 합계
 */
class RevenueService
{
    /**
     * 행사 매출 데이터.
     *
     * @return array<string, mixed>
     */
    public function eventRevenue(EventRound $event): array
    {
        $started = in_array($event->status, [EventRound::STATUS_STARTED, EventRound::STATUS_VOTING, EventRound::STATUS_CLOSED], true);

        $rosters = EventRoster::query()
            ->with('payback')
            ->where('event_id', $event->id)
            ->get();

        $people     = [];
        $byPlatform = [];
        $totals     = [
            'people'           => 0,
            'paid_people'      => 0,
            'free_people'      => 0,
            'early_people'     => 0,
            'transfer_people'  => 0,
            'no_show'          => 0,
            'missing_price'    => 0,
            'missing_transfer' => 0,
            'gross'            => 0,
            'platform_fee'     => 0,
            'payback'          => 0,
        ];

        foreach ($rosters as $r) {
            $platform = (string) $r->platform;
            $gender   = $r->gender === Member::GENDER_FEMALE ? Member::GENDER_FEMALE : Member::GENDER_MALE;
            $payback  = $r->payback;
            $noShow   = $started && $r->checked_in_at === null;

            // 결제 금액: 무료 → 0, 계좌이체 → 명단에 적은 금액, 페이백 대상 → 기록된 결제 금액, 그 외 → 참가비 설정값
            $missing = false;
            if ($r->isFree()) {
                $gross = 0;
            } elseif ($r->isTransfer()) {
                $missing = $r->paid_amount === null;
                $gross   = (int) ($r->paid_amount ?? 0);
            } elseif ($payback !== null) {
                $gross = (int) $payback->paid_amount;
            } else {
                $price   = $event->paidPriceFor($platform, $gender, $r->isEarlyBird());
                $missing = $price === null;
                $gross   = (int) ($price ?? 0);
            }

            // 계좌이체는 플랫폼을 거치지 않아 수수료가 없다.
            $fee = $r->isTransfer() ? 0 : intdiv($gross * $event->platformFeeRateFor($platform), 100);

            // 노쇼 페이백은 돌려주지 않는다. (입금 완료된 건은 노쇼여도 이미 나간 돈)
            $paybackAmount = 0;
            if ($payback !== null && (! $noShow || $payback->isTransferred())) {
                $paybackAmount = (int) $payback->payback_amount;
            }

            $people[] = [
                'id'             => $r->id,
                'name'           => $r->name,
                'gender'         => $gender,
                'platform'       => $platform,
                'ticket_no'      => $r->ticket_no,
                'pay_type'       => $r->pay_type ?: EventRoster::PAY_NORMAL,
                'paid_amount'    => $r->paid_amount, // 계좌이체(T) 결제 금액
                'checked_in'     => $r->checked_in_at !== null,
                // 이탈(환불) 처리된 사람: 체크인은 남아 있고 번호표가 비워진 상태
                'is_left'        => $r->isLeft(),
                'is_no_show'     => $noShow,
                'missing_price'  => $missing,
                'gross'          => $gross,
                'platform_fee'   => $fee,
                'payback'        => $paybackAmount,
                'payback_rate'   => $payback?->payback_rate,
                'payback_done'   => $payback?->isTransferred() ?? false,
                'net'            => $gross - $fee - $paybackAmount,
            ];

            $bucket = &$byPlatform[$platform][$gender];
            $bucket ??= ['people' => 0, 'normal' => 0, 'free' => 0, 'early' => 0, 'transfer' => 0, 'gross' => 0, 'platform_fee' => 0, 'payback' => 0, 'types' => []];
            $bucket['people']++;
            // 결제 유형(정가·얼리버드·무료·계좌이체)별 인원·결제 금액·수수료. 위 합계(gross·platform_fee)를 유형으로 나눠 담은 것이라 합치면 같다. (화면 계산용)
            $typeCode = $r->pay_type ?: EventRoster::PAY_NORMAL;
            $type     = &$bucket['types'][$typeCode];
            $type   ??= ['people' => 0, 'gross' => 0, 'platform_fee' => 0];
            $type['people']       += 1;
            $type['gross']        += $gross;
            $type['platform_fee'] += $fee;
            unset($type);
            $bucket['normal']       += ($r->pay_type ?: EventRoster::PAY_NORMAL) === EventRoster::PAY_NORMAL ? 1 : 0;
            $bucket['free']         += $r->isFree() ? 1 : 0;
            $bucket['early']        += $r->isEarlyBird() ? 1 : 0;
            $bucket['transfer']     += $r->isTransfer() ? 1 : 0;
            $bucket['gross']        += $gross;
            $bucket['platform_fee'] += $fee;
            $bucket['payback']      += $paybackAmount;
            unset($bucket);

            $totals['people']++;
            $totals['free_people']      += $r->isFree() ? 1 : 0;
            $totals['paid_people']      += $r->isFree() ? 0 : 1;
            $totals['early_people']     += $r->isEarlyBird() ? 1 : 0;
            $totals['transfer_people']  += $r->isTransfer() ? 1 : 0;
            $totals['no_show']          += $noShow ? 1 : 0;
            // 금액 누락: 계좌이체는 이체 금액 미입력, 그 외는 행사 참가비 미설정으로 나눠 센다.
            $totals['missing_price']    += $missing && ! $r->isTransfer() ? 1 : 0;
            $totals['missing_transfer'] += $missing && $r->isTransfer() ? 1 : 0;
            $totals['gross']            += $gross;
            $totals['platform_fee']     += $fee;
            $totals['payback']          += $paybackAmount;
        }

        $costs     = $event->costs()->get(['id', 'name', 'amount']);
        $costTotal = (int) $costs->sum('amount');

        $totals['income']     = $totals['gross'] - $totals['platform_fee'] - $totals['payback'];
        $totals['cost']       = $costTotal;
        $totals['net_profit'] = $totals['income'] - $costTotal;

        usort($people, fn (array $a, array $b): int => [
            $a['platform'], $a['gender'] === Member::GENDER_MALE ? 0 : 1, $a['ticket_no'] ?? PHP_INT_MAX, (string) $a['name'],
        ] <=> [
            $b['platform'], $b['gender'] === Member::GENDER_MALE ? 0 : 1, $b['ticket_no'] ?? PHP_INT_MAX, (string) $b['name'],
        ]);

        return [
            'totals'      => $totals,
            'by_platform' => $byPlatform,
            'people'      => $people,
            'costs'       => $costs->map(fn (EventCost $c): array => ['id' => $c->id, 'name' => $c->name, 'amount' => $c->amount])->values()->all(),
            'fees'        => [
                'prices'             => $event->fee_prices ?? [],
                'early_bird_rates'   => $event->early_bird_rates ?? [],
                // 화면 표시용: 설정하지 않은 플랫폼은 기본 수수료율로 채운다.
                'platform_fee_rates' => collect(Member::platformOptions())
                    ->mapWithKeys(fn (array $opt): array => [$opt['id'] => $event->platformFeeRateFor($opt['id'])])
                    ->all(),
            ],
        ];
    }

    /**
     * 비용 항목을 입력 목록으로 통째로 맞춘다. (입력 순서 = sort_order)
     *
     * @param list<array{name:string, amount:int}> $items
     */
    public function syncCosts(int $eventId, array $items): array
    {
        try {
            EventRound::findOrFail($eventId);

            DB::transaction(function () use ($eventId, $items): void {
                EventCost::where('event_id', $eventId)->delete();
                $now  = now();
                $rows = [];
                foreach (array_values($items) as $order => $item) {
                    $rows[] = [
                        'event_id'   => $eventId,
                        'name'       => trim($item['name']),
                        'amount'     => (int) $item['amount'],
                        'sort_order' => $order,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                if ($rows !== []) {
                    EventCost::insert($rows);
                }
            });

            return helpersSuccessMessage('비용을 저장했습니다.');
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /**
     * 신청자 결제 유형 변경 (정가 / 얼리버드 / 무료). 페이백과 맞물리는 규칙은 PaybackService::applyRosterPayment 한 곳에서 처리한다.
     */
    public function setPayType(int $eventId, int $rosterId, string $payType, ?int $paidAmount = null): array
    {
        $input = ['pay_type' => $payType];
        if ($payType === EventRoster::PAY_TRANSFER) {
            $input['paid_amount'] = $paidAmount;
        }

        return app(PaybackService::class)->applyRosterPayment($eventId, $rosterId, $input);
    }

    /**
     * 신청자 페이백 비율 변경 (없음 / 80% / 100%).
     */
    public function setPaybackRate(int $eventId, int $rosterId, ?int $rate): array
    {
        return app(PaybackService::class)->applyRosterPayment($eventId, $rosterId, ['payback_rate' => $rate]);
    }
}
