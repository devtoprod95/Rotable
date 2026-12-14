<?php

namespace App\Services\Rotation;

use App\Models\EventPayback;
use App\Models\EventRoster;
use App\Models\EventRound;
use App\Models\FinanceExpense;
use App\Models\Member;
use Carbon\CarbonImmutable;

/**
 * 손익 현황 — 기간 안 행사의 순이익 합계에서 운영 지출을 빼 최종 순이익을 낸다.
 *
 * - 행사 매출은 저장하지 않고 RevenueService::eventRevenue() 로 매번 계산한다. (매출 화면과 같은 값)
 *   행사 순이익 = 결제 - 플랫폼 수수료 - 페이백 - 행사 비용(event_costs)
 * - 운영 지출(finance_expenses)은 지출일(spent_on)의 달에 집계한다. 지출(-)은 빼고 수입(+)은 더한다. (FinanceExpense::signedAmount)
 * - 최종 순이익 = 행사 순이익 합계 - (운영 지출 - 운영 수입)
 * - 투자 = 행사 비용 + 운영 지출 + 100% 페이백 손해분(80% 를 넘는 20%). 최종 순이익과 비교해 투자 대비 순이익을 본다.
 * - 행사는 종료(X)된 행사만, 행사 일시(event_time)의 달에 집계한다. 종료 전 행사는 결제·페이백이 아직 바뀔 수 있어 뺀다.
 *   (빠진 행사 수는 pending_events 로 알려 화면에서 안내한다)
 */
class MonthlyRevenueService
{
    /** 한 번에 조회할 수 있는 최대 개월 수 (기간 조회) */
    public const MAX_MONTHS = 36;

    public function __construct(protected RevenueService $revenueService)
    {
    }

    /**
     * 조회 기간 [시작, 끝] 을 만든다.
     *
     * @param  'month'|'year'|'range'  $mode
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: string}  시작(00:00), 끝(23:59:59), 화면 표기
     */
    public function period(string $mode, ?string $month, ?string $year, ?string $from, ?string $to): array
    {
        if ($mode === 'year') {
            $start = CarbonImmutable::create((int) ($year ?: now()->year), 1, 1)->startOfDay();

            return [$start, $start->endOfYear(), $start->year . '년'];
        }

        if ($mode === 'range') {
            $start = CarbonImmutable::parse($from ?: now()->startOfMonth()->toDateString())->startOfDay();
            $end   = CarbonImmutable::parse($to ?: now()->toDateString())->endOfDay();

            return [$start, $end, $start->format('Y.m.d') . ' ~ ' . $end->format('Y.m.d')];
        }

        $start = CarbonImmutable::parse(($month ?: now()->format('Y-m')) . '-01')->startOfDay();

        return [$start, $start->endOfMonth(), $start->format('Y년 n월')];
    }

    /**
     * 기간 매출 데이터.
     *
     * @return array<string, mixed>
     */
    public function summary(CarbonImmutable $start, CarbonImmutable $end, string $label): array
    {
        $months = [];
        for ($m = $start->startOfMonth(); $m->lessThanOrEqualTo($end); $m = $m->addMonth()) {
            $months[$m->format('Y-m')] = $this->emptyRow($m->format('Y-m'), $m->format('Y년 n월'));
        }

        $types = EventRound::typeOptions();

        $events       = [];
        $costItems    = [];
        $paybackRates = [];
        $rounds       = EventRound::query()
            ->where('status', EventRound::STATUS_CLOSED)
            ->whereBetween('event_time', [$start, $end])
            ->orderBy('event_time')
            ->get();

        $pendingEvents = EventRound::query()
            ->where('status', '!=', EventRound::STATUS_CLOSED)
            ->whereBetween('event_time', [$start, $end])
            ->count();

        foreach ($rounds as $event) {
            $revenue = $this->revenueService->eventRevenue($event);
            $t       = $revenue['totals'];
            $key     = $event->event_time->format('Y-m');

            // 남/여 신청 인원: 매출 계산의 플랫폼·성별 집계(by_platform)를 합친다.
            $byGender = [Member::GENDER_MALE => 0, Member::GENDER_FEMALE => 0];
            foreach ($revenue['by_platform'] as $genders) {
                foreach ($genders as $gender => $bucket) {
                    $byGender[$gender] = ($byGender[$gender] ?? 0) + $bucket['people'];
                }
            }

            $detail = $this->eventDetail($event, $revenue);
            foreach ($detail['costs'] as $c) {
                $costItems[$c['name']] = ($costItems[$c['name']] ?? 0) + $c['amount'];
            }
            // 100% 페이백의 손해분: 80% 까지는 기본 페이백(수수료로 회수)이라 손해가 아니고, 그 위의 20% 만 손해(투자)로 본다.
            //  손해분 = 100% 페이백 금액 × (100 - 80) / 100
            $fullPayback = (int) collect($detail['paybacks'])
                ->where('rate', EventPayback::RATE_FULL)
                ->sum(fn (array $pb): int => intdiv($pb['amount'] * (EventPayback::RATE_FULL - EventPayback::RATE_PARTIAL), EventPayback::RATE_FULL));

            foreach ($detail['paybacks'] as $pb) {
                $paybackRates[$pb['key']] ??= ['key' => $pb['key'], 'pay_type' => $pb['pay_type'], 'pay_label' => $pb['pay_label'], 'rate' => $pb['rate'], 'people' => 0, 'amount' => 0, 'done' => 0];
                $paybackRates[$pb['key']]['people'] += $pb['people'];
                $paybackRates[$pb['key']]['amount'] += $pb['amount'];
                $paybackRates[$pb['key']]['done']   += $pb['done'];
            }

            $months[$key]['events']++;
            $months[$key]['gross']        += $t['gross'];
            $months[$key]['platform_fee'] += $t['platform_fee'];
            $months[$key]['payback']      += $t['payback'];
            $months[$key]['income']       += $t['income'];
            $months[$key]['event_cost']   += $t['cost'];
            $months[$key]['event_profit'] += $t['net_profit'];
            $months[$key]['missing']      += $t['missing_price'] + $t['missing_transfer'];
            $months[$key]['payback_full'] += $fullPayback;

            $events[] = [
                'id'           => $event->id,
                'title'        => $event->title,
                'date'         => $event->event_time->format('Y-m-d H:i'),
                'type'         => $event->type,
                'type_label'   => $types[$event->type] ?? $event->type,
                'people'       => $t['people'],
                'male'         => $byGender[Member::GENDER_MALE],
                'female'       => $byGender[Member::GENDER_FEMALE],
                'gross'        => $t['gross'],
                'platform_fee' => $t['platform_fee'],
                'payback'      => $t['payback'],
                'income'       => $t['income'],
                'event_cost'   => $t['cost'],
                'event_profit' => $t['net_profit'],
                'missing'      => $t['missing_price'] + $t['missing_transfer'],
                'revenue_url'  => route('admin.rotation.event.revenue', $event->id),
                'pay_types'    => $detail['pay_types'],
                'paybacks'     => $detail['paybacks'],
                'costs'        => $detail['costs'],
            ];
        }

        $expenses = FinanceExpense::query()
            ->whereBetween('spent_on', [$start->toDateString(), $end->toDateString()])
            ->orderBy('spent_on')
            ->orderBy('id')
            ->get();

        $byCategory = [];
        // expense = 지출 - 수입 (순 운영 지출, 음수면 수입이 더 많음). 투자에는 지출(expense_out)만 넣는다.
        foreach ($expenses as $e) {
            $key = $e->spent_on->format('Y-m');

            $months[$key]['expense']     -= $e->signedAmount();
            $months[$key]['expense_out'] += $e->isIncome() ? 0 : $e->amount;
            $months[$key]['expense_in']  += $e->isIncome() ? $e->amount : 0;
            $byCategory[$e->category]     = ($byCategory[$e->category] ?? 0) + $e->signedAmount();
        }

        $totals = $this->emptyRow('', '합계');
        foreach ($months as &$row) {
            $row['final'] = $row['event_profit'] - $row['expense'];
            // 투자 = 행사 비용 + 운영 지출(수입 제외) + 100% 페이백 손해분(20%)
            $row['invest'] = $row['event_cost'] + $row['expense_out'] + $row['payback_full'];
            foreach (['events', 'gross', 'platform_fee', 'payback', 'payback_full', 'income', 'event_cost', 'event_profit', 'expense', 'expense_out', 'expense_in', 'final', 'invest', 'missing'] as $k) {
                $totals[$k] += $row[$k];
            }
        }
        unset($row);

        return [
            'period'         => ['start' => $start->toDateString(), 'end' => $end->toDateString(), 'label' => $label],
            'pending_events' => $pendingEvents,
            'totals'         => $totals,
            'months'         => array_values($months),
            'events'         => $events,
            'expenses'       => $expenses->map(fn (FinanceExpense $e): array => [
                'id'       => $e->id,
                'spent_on' => $e->spent_on->toDateString(),
                'type'     => $e->type,
                'category' => $e->category,
                'name'     => $e->name,
                'amount'   => $e->amount,
                'memo'     => $e->memo,
            ])->values()->all(),
            'cost_items'     => collect($costItems)
                ->map(fn (int $amount, string $name): array => ['name' => $name, 'amount' => $amount])
                ->sortByDesc('amount')
                ->values()
                ->all(),
            'payback_rates'  => collect($paybackRates)
                ->sortBy([['pay_type', 'desc'], ['rate', 'desc']])
                ->values()
                ->all(),
            'by_category'    => collect(FinanceExpense::CATEGORIES)
                ->filter(fn (string $c): bool => isset($byCategory[$c]))
                ->map(fn (string $c): array => ['category' => $c, 'amount' => $byCategory[$c]])
                ->values()
                ->all(),
        ];
    }

    /**
     * 운영 지출 추가. id 가 있으면 수정.
     *
     * @param array{spent_on:string, type:string, category:string, name:string, amount:int, memo:?string} $input
     */
    public function saveExpense(?int $id, array $input): array
    {
        try {
            $expense = $id === null ? new FinanceExpense() : FinanceExpense::findOrFail($id);
            $expense->fill($input)->save();

            return helpersSuccessMessage($id === null ? '지출을 추가했습니다.' : '지출을 수정했습니다.');
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /**
     * 운영 지출 삭제.
     */
    public function deleteExpense(int $id): array
    {
        try {
            FinanceExpense::findOrFail($id)->delete();

            return helpersSuccessMessage('지출을 삭제했습니다.');
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /**
     * 행사 1건의 결제 유형 · 페이백 · 비용 항목 내역. (RevenueService::eventRevenue() 결과에서 뽑는다)
     *
     * - pay_types: 결제 유형별 인원. 얼리버드는 플랫폼별 할인율(%)을 함께 준다.
     * - paybacks : 실제로 빠진 페이백(people[].payback > 0)만 결제 유형(정가/얼리버드) × 비율별로 묶는다. (노쇼 미지급은 빠진다)
     *
     * @param  array<string, mixed>  $revenue
     * @return array{pay_types: list<array<string, mixed>>, paybacks: list<array<string, mixed>>, costs: list<array{name:string, amount:int}>}
     */
    private function eventDetail(EventRound $event, array $revenue): array
    {
        $payLabels = EventRoster::payTypeOptions();
        $platforms = collect(Member::platformOptions())->pluck('label', 'id');

        $payCounts = array_fill_keys(array_keys($payLabels), 0);
        $earlyBy   = [];
        $paybacks  = [];
        foreach ($revenue['people'] as $p) {
            $payCounts[$p['pay_type']] = ($payCounts[$p['pay_type']] ?? 0) + 1;

            if ($p['pay_type'] === EventRoster::PAY_EARLY_BIRD) {
                $earlyBy[$p['platform']] = ($earlyBy[$p['platform']] ?? 0) + 1;
            }

            if ($p['payback'] > 0) {
                // 결제 유형(정가/얼리버드) × 비율로 묶는다. 같은 100% 여도 얼리버드는 돌려주는 금액이 다르다.
                $rate = (int) $p['payback_rate'];
                $key  = $p['pay_type'] . ':' . $rate;

                $paybacks[$key] ??= [
                    'key'       => $key,
                    'pay_type'  => $p['pay_type'],
                    'pay_label' => $payLabels[$p['pay_type']] ?? $p['pay_type'],
                    'rate'      => $rate,
                    'people'    => 0,
                    'amount'    => 0,
                    'done'      => 0,
                ];
                $paybacks[$key]['people']++;
                $paybacks[$key]['amount'] += $p['payback'];
                $paybacks[$key]['done']   += $p['payback_done'] ? 1 : 0;
            }
        }

        $payTypes = [];
        foreach ($payLabels as $code => $label) {
            if ($payCounts[$code] === 0) {
                continue;
            }
            $row = ['code' => $code, 'label' => $label, 'people' => $payCounts[$code]];
            if ($code === EventRoster::PAY_EARLY_BIRD) {
                $row['rates'] = collect($earlyBy)->map(fn (int $n, string $platform): array => [
                    'platform' => $platforms[$platform] ?? $platform,
                    'rate'     => $event->earlyBirdRateFor($platform),
                    'people'   => $n,
                ])->values()->all();
            }
            $payTypes[] = $row;
        }

        // 정가 → 얼리버드, 같은 유형 안에서는 높은 비율부터
        $payOrder = array_flip(array_keys($payLabels));
        uasort($paybacks, fn (array $a, array $b): int => [$payOrder[$a['pay_type']] ?? 99, -$a['rate']] <=> [$payOrder[$b['pay_type']] ?? 99, -$b['rate']]);

        return [
            'pay_types' => $payTypes,
            'paybacks'  => array_values($paybacks),
            'costs'     => array_map(fn (array $c): array => ['name' => $c['name'], 'amount' => (int) $c['amount']], $revenue['costs']),
        ];
    }

    /**
     * 월(또는 합계) 1줄의 빈 값.
     *
     * @return array<string, int|string>
     */
    private function emptyRow(string $month, string $label): array
    {
        return [
            'month'        => $month,
            'label'        => $label,
            'events'       => 0,
            'gross'        => 0,
            'platform_fee' => 0,
            'payback'      => 0,
            'income'       => 0,
            'event_cost'   => 0,
            'event_profit' => 0,
            'expense'      => 0,
            'expense_out'  => 0,
            'expense_in'   => 0,
            'final'        => 0,
            'payback_full' => 0,
            'invest'       => 0,
            'missing'      => 0,
        ];
    }
}
