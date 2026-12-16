<?php

namespace App\Services\Rotation;

use App\Events\RotationUpdated;
use App\Models\EventAfter;
use App\Models\EventRound;
use App\Models\Member;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * 1:1 소개팅 애프터(마지막 로테이션 1명 확정 선택) 도메인 서비스.
 *
 * - 참가자: 마지막 턴에 이성 1명을 한 번만 선택한다. (수정·삭제 불가)
 * - 관리자: 선택을 마감하면 참가자 화면에 "서로 선택한 상대"의 번호가 공개된다.
 * - 번호는 복사하지 않고 members.phone 을 읽는다. 상호 선택 판정은 mutualMap() 한 곳에서 한다.
 */
class AfterService
{
    public function __construct(protected MemberLabelService $labeler)
    {
    }

    /* ======================================================================
     | 참가자: 선택
     * ==================================================================== */

    /**
     * 애프터 대상을 확정 선택한다. 한 번 선택하면 바꿀 수 없다.
     *
     * @return array{isSuccess:bool, msg:string}
     */
    public function select(Member $me, int $targetId): array
    {
        try {
            DB::transaction(function () use ($me, $targetId): void {
                /** @var EventRound|null $event */
                $event = EventRound::lockForUpdate()->find($me->event_id);
                if ($event === null || ! $event->isAfterSelectable()) {
                    throw new Exception('지금은 애프터를 선택할 수 없어요.');
                }

                // 같은 사람의 동시 요청을 직렬화한다.
                Member::query()->lockForUpdate()->find($me->id);

                if (EventAfter::where('event_id', $event->id)->where('member_id', $me->id)->exists()) {
                    throw new Exception('이미 애프터를 선택했어요. 선택은 바꿀 수 없어요.');
                }

                $oppositeGen = $me->gender === Member::GENDER_MALE ? Member::GENDER_FEMALE : Member::GENDER_MALE;
                $target      = Member::query()
                    ->where('id', $targetId)
                    ->where('event_id', $event->id)
                    ->where('gender', $oppositeGen)
                    ->where('id', '!=', $me->id)
                    ->first();
                if ($target === null || $target->isLeft()) {
                    throw new Exception('선택할 수 없는 상대예요.');
                }

                EventAfter::create([
                    'event_id'  => $event->id,
                    'member_id' => $me->id,
                    'target_id' => $target->id,
                ]);
            });

            return helpersSuccessMessage('애프터 선택을 완료했어요. ☕');
        } catch (QueryException) {
            // (event_id, member_id) unique 충돌: 동시 요청으로 이미 저장됨
            return helpersFailMessage('이미 애프터를 선택했어요. 선택은 바꿀 수 없어요.');
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /* ======================================================================
     | 관리자: 마감 / 결과
     * ==================================================================== */

    /**
     * 애프터 선택을 마감한다. 마감하면 참가자 화면에 상호 선택한 상대의 번호가 공개된다.
     *
     * @return array{isSuccess:bool, msg:string, data?:array{after_closed:bool}}
     */
    public function close(int $eventId): array
    {
        try {
            DB::transaction(function () use ($eventId): void {
                /** @var EventRound|null $event */
                $event = EventRound::lockForUpdate()->find($eventId);
                if ($event === null) {
                    throw new Exception('행사를 찾을 수 없습니다.');
                }
                if (! $event->isOneToOne()) {
                    throw new Exception('애프터는 1:1 소개팅에서만 사용할 수 있습니다.');
                }
                if ($event->isAfterClosed()) {
                    throw new Exception('이미 애프터 선택이 마감되었습니다.');
                }
                if (! $event->isLastRound()) {
                    throw new Exception('마지막 턴에서만 애프터 선택을 마감할 수 있습니다.');
                }

                $event->after_closed_at = now();
                $event->save();
            });

            // 참가자 홈을 실시간 갱신해 결과를 바로 보여준다.
            broadcast(new RotationUpdated($eventId));

            $result         = helpersSuccessMessage('애프터 선택을 마감했습니다. 참가자 화면에 결과가 공개됩니다.');
            $result['data'] = ['after_closed' => true];

            return $result;
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /**
     * 관리자 애프터 결과. 마감 전에도 현재까지의 선택 기준으로 보여준다.
     *
     * - pairs  : 서로 선택한 쌍(남자 기준 한 번씩)
     * - one_way: 한쪽만 선택한 건 (from → to)
     * - none   : 아직 선택하지 않은 회원
     *
     * @return array{
     *     after_closed: bool,
     *     chosen: int,
     *     total: int,
     *     pairs: array<int, array{male: array<string, mixed>, female: array<string, mixed>}>,
     *     one_way: array<int, array{from: array<string, mixed>, to: array<string, mixed>}>,
     *     none: array<int, array<string, mixed>>
     * }
     */
    public function resultList(int $eventId): array
    {
        $event = EventRound::find($eventId);

        $afters = EventAfter::query()
            ->with(['member', 'target'])
            ->where('event_id', $eventId)
            ->get();

        $mutual   = $this->mutualMap($afters);
        $labelMap = $this->labeler->labelMap($eventId);

        $pairs  = [];
        $oneWay = [];
        foreach ($afters as $after) {
            if ($after->member === null || $after->target === null) {
                continue;
            }

            if (isset($mutual[$after->member_id][$after->target_id])) {
                // 쌍은 남자 쪽 행에서 한 번만 낸다.
                if ($after->member->gender === Member::GENDER_MALE) {
                    $pairs[] = [
                        'male'   => $this->person($after->member, $labelMap),
                        'female' => $this->person($after->target, $labelMap),
                    ];
                }

                continue;
            }

            $oneWay[] = [
                'from' => $this->person($after->member, $labelMap),
                'to'   => $this->person($after->target, $labelMap),
            ];
        }

        $chosenIds = $afters->pluck('member_id')->all();
        $members   = Member::query()->where('event_id', $eventId)->get()->reject(fn (Member $m): bool => $m->isLeft());
        $none      = $members
            ->reject(fn (Member $m): bool => in_array($m->id, $chosenIds, true))
            ->map(fn (Member $m): array => $this->person($m, $labelMap))
            ->all();

        usort($pairs, fn (array $a, array $b): int => $this->compareByTicket($a['male'], $b['male']));
        usort($oneWay, fn (array $a, array $b): int => $this->compareByTicket($a['from'], $b['from']));
        usort($none, fn (array $a, array $b): int => $this->compareByTicket($a, $b));

        return [
            'after_closed' => $event?->isAfterClosed() ?? false,
            'chosen'       => count($chosenIds),
            'total'        => $members->count(),
            'pairs'        => $pairs,
            'one_way'      => $oneWay,
            'none'         => array_values($none),
        ];
    }

    /* ======================================================================
     | 참가자: 내 화면 상태
     * ==================================================================== */

    /**
     * 참가자 홈에 내려줄 애프터 상태.
     *
     * - open     : 지금 선택 가능한지 (이미 선택했으면 false)
     * - closed   : 관리자가 마감했는지 (마감되면 결과 공개)
     * - chosen_id: 내가 선택한 상대 id (없으면 null)
     * - result   : 마감 후 내 결과. 선택하지 않았으면 null.
     *              matched=true 면 상대 번호표·번호를 공개하고, false 면 "연결되지 않음"만 알린다.
     *              (누가 나를 골랐는지는 공개하지 않는다)
     *
     * @return array{open:bool, closed:bool, closed_at:?int, chosen_id:?int, result:?array{matched:bool, partner:?array{id:int, name:?string, phone:?string}}}
     */
    public function memberState(Member $me, EventRound $event, ?int $tableCount = null): array
    {
        $mine = EventAfter::query()
            ->where('event_id', $event->id)
            ->where('member_id', $me->id)
            ->first();

        // 결과는 마지막 턴에서만 공개한다. (되돌리기로 마지막 턴을 벗어나면 숨김)
        $closed = $event->isAfterClosed() && $event->isLastRound($tableCount);
        $result = null;

        if ($closed && $mine !== null) {
            $pair    = EventAfter::query()
                ->where('event_id', $event->id)
                ->whereIn('member_id', [$me->id, $mine->target_id])
                ->get();
            $mutual  = isset($this->mutualMap($pair)[$me->id][$mine->target_id]);
            $partner = $mutual ? Member::find($mine->target_id, ['id', 'name', 'phone']) : null;

            $result = [
                'matched' => $partner !== null,
                'partner' => $partner === null ? null : [
                    'id'    => $partner->id,
                    'name'  => $partner->name,
                    'phone' => $partner->phone,
                ],
            ];
        }

        return [
            'open'      => $mine === null && $event->isAfterSelectable($tableCount),
            'closed'    => $closed,
            // 마감 시각(유닉스 초). 프론트가 "이번 마감 결과를 봤는지"를 이 값으로 구분한다. (다시 마감하면 값이 바뀐다)
            'closed_at' => $closed ? $event->after_closed_at?->timestamp : null,
            'chosen_id' => $mine?->target_id,
            'result'    => $result,
        ];
    }

    /* ======================================================================
     | 상호 선택 판정 (단일 규칙)
     * ==================================================================== */

    /**
     * 선택 목록에서 상호 선택 맵(member_id => [target_id => true])을 만든다. 서로 고른 쪽만 담긴다.
     *
     * @param  Collection<int, EventAfter>  $afters
     * @return array<int, array<int, true>>
     */
    private function mutualMap(Collection $afters): array
    {
        $chosen = [];
        foreach ($afters as $after) {
            $chosen[(int) $after->member_id] = (int) $after->target_id;
        }

        $map = [];
        foreach ($chosen as $memberId => $targetId) {
            if (($chosen[$targetId] ?? null) === $memberId) {
                $map[$memberId][$targetId] = true;
            }
        }

        return $map;
    }

    /* ======================================================================
     | 표기용
     * ==================================================================== */

    /**
     * @param  array<string, array{nickname:?string, platform:?string}>  $labelMap
     * @return array<string, mixed>
     */
    private function person(Member $member, array $labelMap): array
    {
        return [
            'id'         => $member->id,
            'name'       => $member->name,
            'label'      => $this->labeler->label($labelMap, $member->gender, $member->name, $member->platform),
            'gender'     => $member->gender,
            'phone'      => $member->phone,
            'birth_year' => $member->birth_year,
            'job'        => $member->job,
            'height'     => $member->height,
            'region'     => $member->region,
        ];
    }

    /**
     * 번호표 오름차순(숫자는 숫자로). 같은 번호면 남 → 여.
     *
     * @param array{name:?string, gender:?string} $a
     * @param array{name:?string, gender:?string} $b
     */
    private function compareByTicket(array $a, array $b): int
    {
        $key = fn (array $p): array => [
            ctype_digit((string) ($p['name'] ?? '')) ? 0 : 1,
            ctype_digit((string) ($p['name'] ?? '')) ? (int) $p['name'] : 0,
            ($p['gender'] ?? null) === Member::GENDER_MALE ? 0 : 1,
            (string) ($p['name'] ?? ''),
        ];

        return $key($a) <=> $key($b);
    }
}
