<?php

namespace App\Services\Rotation;

use App\Models\EventRoster;
use App\Models\EventRound;
use App\Models\Member;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * 오프라인 로테이블 소개 공개 페이지(/public/offline)에 쓸 데이터.
 *
 * - 예정 일정 · 라인업은 저장하지 않고 원본(event_rounds · event_rosters)에서 매번 읽는다.
 * - 라인업은 나이대(20대 · 30대) · 직업 · 키 · 매력, 남/여 평균 나이 · 키만 보여준다. 이름 · 닉네임 · 연락처는 내보내지 않는다.
 * - 이탈(환불) 처리된 신청자는 EventRoster::notLeft() 로 뺀다.
 */
class OfflineIntroService
{
    /** 예정 일정 최대 개수 */
    public const SCHEDULE_LIMIT = 8;

    public const MATCH_RATE_ADJUSTMENT_POINTS = 15;

    /**
     * 오늘 이후의 예정 행사 + 라인업. 가까운 순.
     *
     * @return list<array{
     *     id:int, title:string, type:string, type_label:string, date:string, weekday:string, time:string, month_day:string,
     *     male:int, female:int, males:list<array{age:string, job:string, height:string}>, females:list<array{age:string, job:string, height:string}>,
     *     avg:array{m:array{age:?int, height:?int}, f:array{age:?int, height:?int}}
     * }>
     */
    public function upcoming(): array
    {
        $weekdays = ['일', '월', '화', '수', '목', '금', '토'];
        $types    = EventRound::typeOptions();

        return EventRound::query()
            ->where('status', '!=', EventRound::STATUS_CLOSED)
            ->where('event_time', '>=', now()->startOfDay())
            ->with(['rosters' => fn ($q) => $q->notLeft()])
            ->orderBy('event_time')
            ->limit(self::SCHEDULE_LIMIT)
            ->get()
            ->map(function (EventRound $event) use ($weekdays, $types): array {
                $rows = $event->rosters
                    ->sortBy([fn ($a, $b) => ($b->birth_year ?? 0) <=> ($a->birth_year ?? 0), fn ($a, $b) => ($b->height ?? 0) <=> ($a->height ?? 0)])
                    ->map(fn (EventRoster $r): array => [
                        'gender' => $r->gender,
                        'age'    => $this->decadeLabel($r->birth_year),
                        'job'    => (string) ($r->job ?? ''),
                        'height' => $r->height !== null ? $r->height . 'cm' : '',
                        'merit'  => (string) ($r->merit ?? ''),
                    ]);
                $males   = $rows->where('gender', Member::GENDER_MALE)->map(fn (array $r): array => array_diff_key($r, ['gender' => 0]))->values()->all();
                $females = $rows->where('gender', Member::GENDER_FEMALE)->map(fn (array $r): array => array_diff_key($r, ['gender' => 0]))->values()->all();
                $time    = $event->event_time;

                return [
                    'id'         => $event->id,
                    'title'      => (string) $event->title,
                    'type'       => $event->type,
                    'type_label' => $types[$event->type] ?? $event->type,
                    'date'       => $time->format('Y-m-d'),
                    'month_day'  => $time->format('n.j'),
                    'weekday'    => $weekdays[$time->dayOfWeek],
                    'time'       => $time->format('H:i'),
                    'male'       => count($males),
                    'female'     => count($females),
                    'males'      => $males,
                    'females'    => $females,
                    'avg'        => EventRound::participantAverages($event->rosters),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * 이번 달 안에서 이미 진행한(오늘 이전) 행사. 달력 날짜에 "종료"와 참여 인원 · 매칭 쌍만 표시하는 용도라 날짜 · 유형 · 숫자만 내보낸다.
     * 상태(종료 처리 여부)는 보지 않는다. 종료 처리를 안 한 지난 행사도 나와야 해서, 참여자가 있는 행사만 남긴다.
     *
     * @return list<array{date:string, type:string, people:int, pairs:int}>
     */
    public function endedThisMonth(): array
    {
        $events = EventRound::query()
            ->where('event_time', '>=', now()->startOfMonth())
            ->where('event_time', '<', now()->startOfDay())
            ->orderBy('event_time')
            ->get(['id', 'type', 'event_time']);

        $ids = $events->pluck('id');

        // 참여 인원: totals() 와 같은 기준 (이탈 제외)
        $people = Member::query()
            ->whereIn('event_id', $ids)
            ->where('name', 'not like', '이탈%')
            ->selectRaw('event_id, count(*) as cnt')
            ->groupBy('event_id')
            ->pluck('cnt', 'event_id');

        // 서로 고른 쌍: A→B, B→A 두 행이 한 쌍 (totals() 와 같은 계산을 행사별로)
        $pairs = DB::table('event_votes as v1')
            ->join('event_votes as v2', function ($join) {
                $join->on('v1.event_id', '=', 'v2.event_id')
                    ->on('v1.voter_id', '=', 'v2.target_id')
                    ->on('v1.target_id', '=', 'v2.voter_id');
            })
            ->whereIn('v1.event_id', $ids)
            ->selectRaw('v1.event_id, count(*) as cnt')
            ->groupBy('v1.event_id')
            ->pluck('cnt', 'event_id');

        return $events
            ->filter(fn (EventRound $event): bool => ($people[$event->id] ?? 0) > 0) // 참여자가 없는 행사(미운영 · 취소)는 뺀다
            ->map(fn (EventRound $event): array => [
                'date'   => $event->event_time->format('Y-m-d'),
                'type'   => $event->type,
                'people' => (int) ($people[$event->id] ?? 0),
                'pairs'  => intdiv((int) ($pairs[$event->id] ?? 0), 2),
            ])
            ->values()
            ->all();
    }

    /**
     * 라인업 나이 표기: "20대" · "30대". 출생연도가 없으면 빈 문자열.
     * 상세페이지 참가자 명단 이미지의 나이대 표기(detail.blade.php rosterAgeText 'decade')와 같은 계산: 올해 - 출생연도 + 1.
     */
    private function decadeLabel(?int $birthYear): string
    {
        if ($birthYear === null) {
            return '';
        }

        return intdiv(max(0, now()->year - $birthYear + 1), 10) * 10 . '대';
    }

    /**
     * 공개 소개 페이지와 참가자 명단 이미지에 쓰는 종료 행사 누적 통계.
     * 보정 성공률을 전체 투표에 적용하고 상호 선택 두 표를 한 쌍으로 환산한다.
     *
     * @return array{events:int, people:int, pairs:int, match_rate:int, adjusted_pairs:int, adjusted_match_rate:int}
     */
    public function totals(): array
    {
        $closedIds = EventRound::query()->where('status', EventRound::STATUS_CLOSED)->pluck('id');

        $people = Member::query()
            ->whereIn('event_id', $closedIds)
            ->where('name', 'not like', '이탈%') // Member::isLeft() 와 같은 기준 (번호표가 '이탈…')
            ->count();

        // 전체 선택 중 상대도 나를 선택한 표의 비율. 상호 선택 한 쌍은 두 표에 해당한다.
        $votes = DB::table('event_votes as v1')
            ->leftJoin('event_votes as v2', function (JoinClause $join): void {
                $join->on('v1.event_id', '=', 'v2.event_id')
                    ->on('v1.voter_id', '=', 'v2.target_id')
                    ->on('v1.target_id', '=', 'v2.voter_id');
            })
            ->whereIn('v1.event_id', $closedIds)
            ->selectRaw('COUNT(*) AS total_votes, COUNT(v2.id) AS mutual_votes')
            ->first();

        $totalVotes    = (int) $votes->total_votes;
        $mutualVotes   = (int) $votes->mutual_votes;
        $matchRate     = $totalVotes > 0 ? (int) round($mutualVotes * 100 / $totalVotes) : 0;
        $adjustedRate  = $totalVotes > 0 ? min(100, $matchRate + self::MATCH_RATE_ADJUSTMENT_POINTS) : 0;
        $adjustedPairs = (int) round($totalVotes * $adjustedRate / 100 / 2);

        return [
            'events'              => $closedIds->count(),
            'people'              => $people,
            'pairs'               => intdiv($mutualVotes, 2),
            'match_rate'          => $matchRate,
            'adjusted_pairs'      => min($adjustedPairs, intdiv($totalVotes, 2)),
            'adjusted_match_rate' => $adjustedRate,
        ];
    }

    /**
     * 유형별 신청 플랫폼 링크. (config/promo.php)
     *
     * @return array<string, list<array{key:string, name:string, color:string, url:?string}>>
     */
    public function platforms(): array
    {
        return collect([EventRound::TYPE_ONE, EventRound::TYPE_WINE])
            ->mapWithKeys(fn (string $type): array => [
                $type => collect(config('promo.platforms', []))
                    ->map(fn (array $p, string $key): array => [
                        'key'   => $key,
                        'name'  => $p['name'],
                        'color' => $p['color'],
                        'url'   => $p['urls'][$type] ?? null,
                    ])
                    ->values()
                    ->all(),
            ])
            ->all();
    }

    /**
     * public/images 의 현장 사진 · 후기 이미지 주소.
     *
     * @return array{solo:list<string>, wine:list<string>, reviews:list<string>}
     */
    public function images(): array
    {
        // GLOB_BRACE 는 Alpine(musl) PHP 에 없을 수 있어 패턴을 하나씩 모은다.
        $list = function (string ...$patterns): array {
            $files = [];
            foreach ($patterns as $pattern) {
                $files = array_merge($files, glob(public_path('images/' . $pattern)) ?: []);
            }
            sort($files);

            return array_map(fn (string $f): string => asset('images/' . basename($f)), $files);
        };

        return [
            'solo'    => $list('on-site_solo*.png'),
            'wine'    => $list('on-site_wine*.png'),
            'reviews' => $list('review*.png', 'review*.jpg', 'review*.jpeg', 'review*.webp'),
        ];
    }
}
