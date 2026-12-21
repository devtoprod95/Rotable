<?php

namespace App\Services;

use App\Models\EventRoster;
use App\Models\EventRound;
use App\Models\Member;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * 방문 통계 집계 서비스.
 *
 * "방문"의 정의:
 * - 회원(members) 레코드 1건 = 1회 방문. (한 행사에 입장/등록하면 1회 방문으로 센다.)
 * - 같은 사람은 전화번호(phone)로 식별한다. 같은 전화번호가 여러 행사에 참여하면
 *   그 전화번호의 누적 방문 횟수가 올라간다.
 */
class VisitStatService
{
    /**
     * 자정 집계와 상세 통계 모두 입장등록 시각을 기준으로 하며 삭제된 회원도 포함한다.
     *
     * @return Builder<Member>
     */
    private function visitsUntil(?CarbonInterface $until): Builder
    {
        $base = Member::query()->withTrashed();
        if ($until !== null) {
            $base->where('members.created_at', '<', $until);
        }

        return $base;
    }

    /**
     * 입장등록 1건을 행사 당시 연령대에 한 번씩 집계한다. 행사 일시가 없으면 등록 연도를 쓴다.
     * 원본은 회원과 행사이며, 행사 목록을 다시 열 때마다 전체 이력을 읽지 않도록 기준 시각별로 잠시 캐시한다.
     *
     * @return array<string, array{total:int, groups:array<int, array{label:string, known:bool, total:int, male:int, female:int}>}>
     */
    public function participationByAge(CarbonInterface $until): array
    {
        return Cache::remember('visit-age:' . $until->timestamp, 600, function () use ($until): array {
            $types = EventRound::typeOptions();
            $stats = array_fill_keys(['all', ...array_keys($types)], ['total' => 0, 'groups' => []]);
            $rows  = $this->visitsUntil($until)
                ->leftJoin('event_rounds', 'event_rounds.id', '=', 'members.event_id')
                ->select(['members.birth_year', 'members.gender', 'event_rounds.type'])
                ->selectRaw('COALESCE(event_rounds.event_time, members.created_at) AS participated_at')
                ->toBase()
                ->cursor();

            foreach ($rows as $row) {
                $year      = (int) substr($row->participated_at, 0, 4);
                $birthYear = (int) $row->birth_year;
                $known     = $birthYear >= 1900 && $birthYear <= $year;
                $start     = $known ? intdiv($year - $birthYear, 5) * 5 : PHP_INT_MAX;
                $scopes    = isset($types[$row->type]) ? ['all', $row->type] : ['all'];

                foreach ($scopes as $scope) {
                    $stats[$scope]['total']++;
                    $stats[$scope]['groups'][$start] ??= [
                        'label'  => $known ? $start . '–' . ($start + 4) . '세' : '연령 미상',
                        'known'  => $known,
                        'total'  => 0,
                        'male'   => 0,
                        'female' => 0,
                    ];
                    $stats[$scope]['groups'][$start]['total']++;
                    if ($row->gender === Member::GENDER_MALE) {
                        $stats[$scope]['groups'][$start]['male']++;
                    } elseif ($row->gender === Member::GENDER_FEMALE) {
                        $stats[$scope]['groups'][$start]['female']++;
                    }
                }
            }

            foreach (array_keys($stats) as $scope) {
                ksort($stats[$scope]['groups']);
            }

            return $stats;
        });
    }

    /**
     * 특정 시점(기준 시각)까지의 방문 통계를 집계한다.
     *
     * 방문 횟수 구간(1~5번, 6번 이상)별로 사람(전화번호) 수를 전체/남/여로 나눠 집계한다.
     * 전화번호의 성별은 그 전화번호의 "가장 최근 방문 레코드" 기준으로 1개로 확정한다.
     * 아울러 노쇼(신청했으나 미참석, event_rosters.checked_in_at is null)를 성별·플랫폼으로 함께 집계한다.
     *
     * 스냅샷 재생성 멱등성을 위해 삭제(soft delete)된 회원도 포함해 집계한다.
     * (집계 기준은 오직 created_at 컷오프이며, 같은 기준 시각이면 몇 번을 돌려도 같은 값이 나온다.)
     *
     * @param CarbonInterface|null $until 이 시각 "이전(미만)"에 생성된 회원만 집계. null 이면 전체.
     * @return array<string, int|array<string, int>> 집계 결과. platform_counts 만 [플랫폼=>수] 중첩 배열이고 나머지는 int.
     */
    public function aggregate(?CarbonInterface $until = null): array
    {
        $base = $this->visitsUntil($until);

        // 총 방문 수 / 성별 방문 수 (방문 = 회원 레코드 1건).
        $total       = (clone $base)->count();
        $totalMale   = (clone $base)->where('gender', Member::GENDER_MALE)->count();
        $totalFemale = (clone $base)->where('gender', Member::GENDER_FEMALE)->count();

        // 신청 플랫폼별 방문 수 (방문 = 회원 레코드 1건).
        // 플랫폼은 늘어날 수 있으므로 하드코딩하지 않고, 실제 데이터의 platform 값을 그대로 집계한다.
        // (Member::platformOptions() 의 모든 플랫폼은 0 으로라도 키가 존재하도록 미리 채운다.)
        $platformCounts = [];
        foreach (Member::platformOptions() as $opt) {
            $platformCounts[$opt['id']] = 0;
        }
        $platformRows = (clone $base)
            ->selectRaw('members.platform as platform, COUNT(*) as cnt')
            ->groupBy('members.platform')
            ->get();
        foreach ($platformRows as $row) {
            $key = $row->platform ?? Member::PLATFORM_MUNTO; // null 은 기본(문토)로 귀속
            $platformCounts[$key] = ($platformCounts[$key] ?? 0) + (int) $row->cnt;
        }

        // 전화번호별 방문 횟수 + 그 전화번호의 대표 성별(가장 최근 방문 레코드)을 구한다.
        $rows = (clone $base)
            ->orderBy('members.phone')
            ->orderBy('members.created_at')
            ->orderBy('members.id')
            ->get(['members.phone', 'members.gender']);

        // phone => ['count' => int, 'gender' => string] (gender 는 가장 최근 레코드로 덮어쓴다)
        $byPhone = [];
        foreach ($rows as $row) {
            $phone = $row->phone;
            if (! isset($byPhone[$phone])) {
                $byPhone[$phone] = ['count' => 0, 'gender' => $row->gender];
            }
            $byPhone[$phone]['count']++;
            $byPhone[$phone]['gender'] = $row->gender; // 정렬상 마지막(=최근) 성별로 확정
        }

        // 구간별 전체/남/여 버킷 초기화.
        $keys = ['visit_1', 'visit_2', 'visit_3', 'visit_4', 'visit_5', 'visit_6_plus'];
        $buckets = [];
        foreach ($keys as $key) {
            $buckets[$key]             = 0;
            $buckets[$key . '_male']   = 0;
            $buckets[$key . '_female'] = 0;
        }

        foreach ($byPhone as $info) {
            $count = (int) $info['count'];
            if ($count < 1) {
                continue;
            }
            $key = $count >= 6 ? 'visit_6_plus' : 'visit_' . $count;

            $buckets[$key]++;
            if ($info['gender'] === Member::GENDER_MALE) {
                $buckets[$key . '_male']++;
            } elseif ($info['gender'] === Member::GENDER_FEMALE) {
                $buckets[$key . '_female']++;
            }
        }

        return array_merge([
            'total_visits'    => $total,
            'total_male'      => $totalMale,
            'total_female'    => $totalFemale,
            'platform_counts' => $platformCounts,
            'type_counts'     => $this->aggregateByType($until),
        ], $buckets, $this->aggregateNoShow($until));
    }

    /**
     * 방문 횟수 구간에 해당하는 사람(전화번호) 목록. 방문 통계 표의 숫자를 눌렀을 때 보여주는 명단용.
     *
     * aggregate() 와 같은 기준(전화번호 단위, 대표 성별 = 가장 최근 방문 레코드, 삭제 회원 포함, created_at 컷오프)으로
     * 골라야 표의 숫자와 명단 인원이 맞는다.
     *
     * @param int         $visitCount 2~5 는 정확히 그 횟수, 6 은 6번 이상
     * @param string|null $gender     M | F | null(전체)
     * @return list<array{phone:string, gender:string, count:int, nickname:?string, platform:?string, events:list<array{title:string, date:string}>}>
     */
    public function peopleByVisitCount(int $visitCount, ?string $gender = null, ?CarbonInterface $until = null): array
    {
        $base = $this->visitsUntil($until);

        $rows = $base
            ->with('eventRound:id,title,event_time')
            ->orderBy('members.phone')
            ->orderBy('members.created_at')
            ->orderBy('members.id')
            ->get(['members.id', 'members.event_id', 'members.phone', 'members.gender', 'members.name', 'members.platform', 'members.created_at']);

        /** @var array<string, list<Member>> $byPhone */
        $byPhone = [];
        foreach ($rows as $row) {
            $byPhone[(string) $row->phone][] = $row;
        }

        // 체크인 명단 닉네임: (행사, 성별, 번호표) → 닉네임. 이탈 회원은 left_member_id 로 잇는다.
        $nickByKey    = [];
        $nickByMember = [];
        EventRoster::query()
            ->get(['event_id', 'gender', 'ticket_no', 'name', 'left_member_id'])
            ->each(function (EventRoster $r) use (&$nickByKey, &$nickByMember): void {
                if ($r->ticket_no !== null) {
                    $nickByKey[$r->event_id . '|' . $r->gender . '|' . (int) $r->ticket_no] = $r->name;
                }
                if ($r->left_member_id !== null) {
                    $nickByMember[(int) $r->left_member_id] = $r->name;
                }
            });

        $out = [];
        foreach ($byPhone as $phone => $visits) {
            $count  = count($visits);
            $latest = $visits[$count - 1];

            $matches = $visitCount >= 6 ? $count >= 6 : $count === $visitCount;
            if (! $matches || ($gender !== null && $latest->gender !== $gender)) {
                continue;
            }

            $nickname = $nickByMember[$latest->id]
                ?? $nickByKey[$latest->event_id . '|' . $latest->gender . '|' . (int) $latest->name]
                ?? null;

            $out[] = [
                'phone'    => (string) $phone,
                'gender'   => (string) $latest->gender,
                'count'    => $count,
                'nickname' => $nickname,
                'platform' => $latest->platform,
                // 최근 행사가 위로
                'events'   => array_values(array_map(fn (Member $m): array => [
                    'title' => (string) ($m->eventRound?->title ?? '삭제된 행사'),
                    'date'  => $m->eventRound?->event_time?->format('Y.m.d') ?? '',
                ], array_reverse($visits))),
            ];
        }

        // 방문 많은 순 → 최근 방문 순
        usort($out, fn (array $a, array $b): int => [$b['count'], $b['events'][0]['date'] ?? ''] <=> [$a['count'], $a['events'][0]['date'] ?? '']);

        return $out;
    }

    /**
     * 행사 타입별(1:1 소개팅 / 와인파티) 참여 인원 — 행사 수/총/남/여/신청 플랫폼별.
     * (참여 = 회원 레코드 1건, 총 방문 집계와 같은 단위·컷오프. 삭제된 회원도 포함해 재집계해도 같은 값)
     *
     * 모든 타입(EventRound::typeOptions() 순서)을 0 으로라도 채워 돌려준다.
     *
     * @return array<string, array{events:int,total:int,male:int,female:int,platform_counts:array<string,int>}>
     */
    private function aggregateByType(?CarbonInterface $until = null): array
    {
        $platformKeys = array_column(Member::platformOptions(), 'id');

        $out = [];
        foreach (array_keys(EventRound::typeOptions()) as $type) {
            $out[$type] = [
                'events' => 0, 'total' => 0, 'male' => 0, 'female' => 0,
                'platform_counts' => array_fill_keys($platformKeys, 0),
            ];
        }

        $base = $this->visitsUntil($until)
            ->join('event_rounds', 'event_rounds.id', '=', 'members.event_id');

        $rows = (clone $base)
            ->selectRaw('event_rounds.type as type, members.gender as gender, members.platform as platform, COUNT(*) as cnt')
            ->groupBy('event_rounds.type', 'members.gender', 'members.platform')
            ->get();

        foreach ($rows as $row) {
            $type = (string) $row->type;
            if (! isset($out[$type])) {
                continue; // 알 수 없는 타입은 제외
            }
            $cnt      = (int) $row->cnt;
            $platform = $row->platform ?? Member::PLATFORM_MUNTO; // null 은 기본(문토)로 귀속
            $out[$type]['total'] += $cnt;
            if ($row->gender === Member::GENDER_MALE) {
                $out[$type]['male'] += $cnt;
            } elseif ($row->gender === Member::GENDER_FEMALE) {
                $out[$type]['female'] += $cnt;
            }
            $out[$type]['platform_counts'][$platform] = ($out[$type]['platform_counts'][$platform] ?? 0) + $cnt;
        }

        // 타입별 행사 수 (참여자가 1명 이상인 행사)
        $eventRows = (clone $base)
            ->selectRaw('event_rounds.type as type, COUNT(DISTINCT members.event_id) as cnt')
            ->groupBy('event_rounds.type')
            ->get();
        foreach ($eventRows as $row) {
            if (isset($out[(string) $row->type])) {
                $out[(string) $row->type]['events'] = (int) $row->cnt;
            }
        }

        return $out;
    }

    /**
     * 노쇼(신청했으나 미참석) 인원을 집계한다.
     *
     * 기준: **종료(X)된 행사**의 체크인 명단(event_rosters) 중 checked_in_at 이 null 인 행 = 미참석(노쇼).
     * (진행 전/중 행사는 아직 체크인이 끝나지 않아 노쇼가 확정되지 않으므로 제외한다.)
     * 방문 통계와 같은 축(성별·플랫폼)으로 분류한다.
     *  - 성별: roster.gender 기준으로 남/여를 각각 명시적으로 집계한다. (M/F 외 값은 어느 쪽에도 넣지 않음)
     *  - 플랫폼: Member::platformOptions() 의 모든 플랫폼 키를 0 으로 채운 뒤 실제 값으로 집계.
     *
     * @param CarbonInterface|null $until 이 시각 "이전(미만)"에 생성된 명단만 집계. null 이면 전체.
     * @return array{no_show_total:int, no_show_male:int, no_show_female:int, no_show_platform_counts:array<string,int>}
     */
    private function aggregateNoShow(?CarbonInterface $until = null): array
    {
        // 노쇼는 "행사가 끝나야" 확정된다. 진행 전/중(P·S·V)인 행사의 명단에서 checked_in_at 이
        // null 인 사람은 아직 체크인 안 한 것일 뿐 노쇼가 아니므로, 종료(X)된 행사만 대상으로 한다.
        $base = EventRoster::query()
            ->whereNull('checked_in_at')
            ->whereHas('eventRound', fn ($q) => $q->where('status', EventRound::STATUS_CLOSED));
        if ($until !== null) {
            $base->where('event_rosters.created_at', '<', $until);
        }

        $total  = (clone $base)->count();
        // 남/여를 각각 명시적으로 센다. (roster.gender 는 체크인 추가 시 M/F 로 정규화되지만,
        // '여를 뺀 나머지=남' 방식은 혹시 모를 null/기타 값을 남으로 과대 집계하므로 쓰지 않는다.)
        $male   = (clone $base)->where('gender', Member::GENDER_MALE)->count();
        $female = (clone $base)->where('gender', Member::GENDER_FEMALE)->count();

        // 플랫폼별 노쇼 수. 방문 플랫폼 집계와 동일하게 모든 플랫폼 키를 0 으로 선채운다.
        $platformCounts = [];
        foreach (Member::platformOptions() as $opt) {
            $platformCounts[$opt['id']] = 0;
        }
        $platformRows = (clone $base)
            ->selectRaw('event_rosters.platform as platform, COUNT(*) as cnt')
            ->groupBy('event_rosters.platform')
            ->get();
        foreach ($platformRows as $row) {
            $key = $row->platform ?? Member::PLATFORM_MUNTO; // null 은 기본(문토)로 귀속
            $platformCounts[$key] = ($platformCounts[$key] ?? 0) + (int) $row->cnt;
        }

        return [
            'no_show_total'           => $total,
            'no_show_male'            => $male,
            'no_show_female'          => $female,
            'no_show_platform_counts' => $platformCounts,
        ];
    }

    /**
     * 특정 행사의 참여자들에 대해 "이 회원이 그 전화번호의 몇 번째 방문인지" 맵을 만든다.
     *
     * - 전화번호 전체 방문 이력을 행사 일시(event_time) → 회원 생성시각(created_at) 순으로 정렬해
     *   순번(1부터)을 매긴다.
     * - 반환 맵의 키는 members.id, 값은 그 회원의 방문 순번(N번째).
     *
     * @param array<int, string> $phones 대상 전화번호들
     * @return array<int, int> member_id => N (몇 번째 방문)
     */
    public function visitOrdinalMap(array $phones): array
    {
        $phones = array_values(array_unique(array_filter($phones)));
        if (empty($phones)) {
            return [];
        }

        // 대상 전화번호들의 모든 방문(회원 레코드)을 행사 일시/생성시각 순으로 가져온다.
        $rows = Member::query()
            ->leftJoin('event_rounds', 'event_rounds.id', '=', 'members.event_id')
            ->whereIn('members.phone', $phones)
            ->orderByRaw('event_rounds.event_time is null') // 일시 없는 건 뒤로
            ->orderBy('event_rounds.event_time')
            ->orderBy('members.created_at')
            ->orderBy('members.id')
            ->get(['members.id', 'members.phone']);

        $ordinalByPhone = [];
        $map            = [];
        foreach ($rows as $row) {
            $phone                  = $row->phone;
            $ordinalByPhone[$phone] = ($ordinalByPhone[$phone] ?? 0) + 1;
            $map[(int) $row->id]    = $ordinalByPhone[$phone];
        }

        return $map;
    }

    /**
     * 전화번호별 "행사 유형별 누적 방문 횟수"를 집계한다.
     *
     * - 한 전화번호가 와인파티/1:1 각각 몇 번 참여했는지(회원 레코드 수)를 센다.
     * - 반환 맵의 키는 전화번호, 값은 [행사타입 => 횟수] 배열. (예: ['wine' => 3, 'one' => 2])
     *   타입이 null 인(행사 미연결) 레코드는 집계에서 제외한다.
     *
     * @param array<int, string> $phones 대상 전화번호들
     * @return array<string, array<string, int>> phone => [type => count]
     */
    public function visitCountsByType(array $phones): array
    {
        $phones = array_values(array_unique(array_filter($phones)));
        if (empty($phones)) {
            return [];
        }

        $rows = Member::query()
            ->leftJoin('event_rounds', 'event_rounds.id', '=', 'members.event_id')
            ->whereIn('members.phone', $phones)
            ->whereNotNull('event_rounds.type')
            ->selectRaw('members.phone as phone, event_rounds.type as event_type, COUNT(*) as cnt')
            ->groupBy('members.phone', 'event_rounds.type')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[$row->phone][$row->event_type] = (int) $row->cnt;
        }

        return $map;
    }
}
