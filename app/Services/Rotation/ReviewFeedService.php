<?php

namespace App\Services\Rotation;

use App\Models\EventRound;
use App\Models\Member;
use Illuminate\Support\Facades\DB;

/**
 * 종료 후기 피드 — 행사가 끝난 뒤 플랫폼(문토 · 프립)에 올릴 이미지 · 글에 넣을 숫자를 모은다.
 *
 * - 값은 저장하지 않고 원본(members · event_votes · event_afters)에서 매번 센다.
 * - 참여 인원은 입장등록한 회원 중 이탈(Member::isLeft)하지 않은 사람만 센다.
 * - 매칭은 서로 고른 쌍(MatchService::mutualPairCount)만, 애프터도 서로 고른 쌍만 센다.
 */
class ReviewFeedService
{
    public function __construct(protected MatchService $matchService)
    {
    }

    /**
     * 피드에 쓸 행사 숫자.
     *
     * @return array{
     *     id:int, title:string, type:string, type_label:string, closed:bool,
     *     date:?string, date_label:?string, weekday:?string,
     *     male:int, female:int, people:int,
     *     match_pairs:int, matched_people:int, match_rate:int,
     *     after_pairs:?int
     * }
     */
    public function stats(EventRound $event): array
    {
        $members = Member::query()->where('event_id', $event->id)->get(['id', 'name', 'gender']);
        $members = $members->reject(fn (Member $m): bool => $m->isLeft());
        $male    = $members->where('gender', Member::GENDER_MALE)->count();
        $female  = $members->where('gender', Member::GENDER_FEMALE)->count();
        $people  = $members->count();

        $matchedPeople = $this->matchedPeopleCount($event->id);
        $weekdays      = ['일', '월', '화', '수', '목', '금', '토'];
        $time          = $event->event_time;

        return [
            'id'             => $event->id,
            'title'          => $event->title,
            'type'           => $event->type,
            'type_label'     => EventRound::typeOptions()[$event->type] ?? $event->type,
            'closed'         => $event->status === EventRound::STATUS_CLOSED,
            'date'           => $time?->format('Y-m-d'),
            'date_label'     => $time ? $time->format('n월 j일') . ' (' . $weekdays[$time->dayOfWeek] . ')' : null,
            'weekday'        => $time ? $weekdays[$time->dayOfWeek] : null,
            'male'           => $male,
            'female'         => $female,
            'people'         => $people,
            'match_pairs'    => $this->matchService->mutualPairCount($event->id),
            'matched_people' => $matchedPeople,
            'match_rate'     => $people > 0 ? (int) round($matchedPeople * 100 / $people) : 0,
            'after_pairs'    => $event->isOneToOne() ? $this->mutualAfterPairCount($event->id) : null,
        ];
    }

    /**
     * 한 쌍 이상 매칭된 사람 수. (한 사람이 여러 명과 매칭돼도 1명으로 센다)
     */
    private function matchedPeopleCount(int $eventId): int
    {
        return DB::table('event_votes as v1')
            ->join('event_votes as v2', function ($join) {
                $join->on('v1.event_id', '=', 'v2.event_id')
                    ->on('v1.voter_id', '=', 'v2.target_id')
                    ->on('v1.target_id', '=', 'v2.voter_id');
            })
            ->where('v1.event_id', $eventId)
            ->distinct()
            ->count('v1.voter_id');
    }

    /**
     * 서로 애프터를 고른 쌍의 수. (A→B, B→A 두 행이 한 쌍)
     */
    private function mutualAfterPairCount(int $eventId): int
    {
        $rows = DB::table('event_afters as a1')
            ->join('event_afters as a2', function ($join) {
                $join->on('a1.event_id', '=', 'a2.event_id')
                    ->on('a1.member_id', '=', 'a2.target_id')
                    ->on('a1.target_id', '=', 'a2.member_id');
            })
            ->where('a1.event_id', $eventId)
            ->count();

        return intdiv($rows, 2);
    }
}
