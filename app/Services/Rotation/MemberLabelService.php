<?php

namespace App\Services\Rotation;

use App\Models\EventRoster;
use App\Models\EventRound;
use App\Models\Member;

/**
 * 관리자 화면용 회원 표기 라벨 — `닉네임(플랫폼)_N호`.
 *
 * - 회원의 번호표(members.name)와 체크인 명단(event_rosters)의 번호표를 (행사, 성별, 번호)로 연결해
 *   체크인 때 적어 둔 닉네임·플랫폼을 붙여 보여준다.
 * - 체크인 명단과 연결되지 않으면 `N호`만 표기한다.
 * - 참가자 화면에는 쓰지 않는다. (상대 닉네임이 보이면 익명성이 깨진다.)
 */
class MemberLabelService
{
    /**
     * 행사 상세의 라벨과 결제 정보를 같은 명단에서 가져온다. 번호표를 반납한 이탈자는 회원 ID로 연결한다.
     *
     * @return array{memberLabels: array<int, string>, memberRosters: array<int, EventRoster>}
     */
    public function participantCardData(EventRound $event): array
    {
        $rosters = $event->rosters()
            ->where(fn ($query) => $query->whereNotNull('ticket_no')->orWhereNotNull('left_member_id'))
            ->with('payback:id,event_roster_id,payback_rate,payback_amount,status')
            ->get(['id', 'gender', 'ticket_no', 'left_member_id', 'name', 'platform', 'pay_type', 'paid_amount']);

        $byTicket = $rosters->whereNotNull('ticket_no')->keyBy(fn (EventRoster $r): string => $this->ticketKey($r->gender, (string) $r->ticket_no));
        $byLeftId = $rosters->whereNotNull('left_member_id')->keyBy('left_member_id');
        $labels   = [];
        $matched  = [];

        foreach ($event->members as $member) {
            $roster = $member->isLeft()
                ? $byLeftId->get($member->id)
                : $byTicket->get($this->ticketKey($member->gender, $member->name));

            if ($roster !== null) {
                $matched[$member->id] = $roster;
            }

            $labels[$member->id] = $this->build(
                $roster ? ['nickname' => $roster->name, 'platform' => $roster->platform] : null,
                $member->name,
                $member->platform,
            );
        }

        return [
            'memberLabels'  => $labels,
            'memberRosters' => $matched,
        ];
    }

    /**
     * 행사의 번호표 → 닉네임/플랫폼 맵. 키는 "성별|번호".
     *
     * @return array<string, array{nickname:?string, platform:?string}>
     */
    public function labelMap(int $eventId): array
    {
        $map = [];

        EventRoster::query()
            ->where('event_id', $eventId)
            ->whereNotNull('ticket_no')
            ->get(['gender', 'ticket_no', 'name', 'platform'])
            ->each(function (EventRoster $r) use (&$map): void {
                $map[$this->ticketKey($r->gender, (string) $r->ticket_no)] = [
                    'nickname' => $r->name,
                    'platform' => $r->platform,
                ];
            });

        // 이탈 처리된 회원: 번호표가 "이탈1234" 로 바뀌어 있으므로, 보관해 둔 left_member_id 로 닉네임·플랫폼을 이어 붙인다.
        EventRoster::query()
            ->where('event_id', $eventId)
            ->whereNotNull('left_member_id')
            ->get(['left_member_id', 'name', 'platform'])
            ->each(function (EventRoster $r) use (&$map): void {
                $member = Member::withTrashed()->find($r->left_member_id, ['id', 'gender', 'name']);
                if ($member !== null) {
                    $map[$this->ticketKey($member->gender, $member->name)] = [
                        'nickname' => $r->name,
                        'platform' => $r->platform,
                    ];
                }
            });

        return $map;
    }

    /**
     * 행사 회원들의 관리자 표기 라벨 맵(회원 id => `닉네임(플랫폼)_N호`).
     *
     * @param  iterable<int, Member>  $members
     * @return array<int, string>
     */
    public function memberLabelsFor(int $eventId, iterable $members): array
    {
        $map = $this->labelMap($eventId);

        $out = [];
        foreach ($members as $m) {
            $out[$m->id] = $this->label($map, $m->gender, $m->name, $m->platform);
        }

        return $out;
    }

    /**
     * 한 회원의 라벨을 만든다.
     *
     * @param array<string, array{nickname:?string, platform:?string}> $map            labelMap() 결과 (키 "성별|번호")
     * @param string|null                                               $memberPlatform 체크인 명단에 플랫폼이 없을 때 쓸 회원의 신청 플랫폼
     */
    public function label(array $map, ?string $gender, ?string $name, ?string $memberPlatform = null): string
    {
        return $this->build($map[$this->ticketKey($gender, $name)] ?? null, $name, $memberPlatform);
    }

    private function ticketKey(?string $gender, ?string $name): string
    {
        $key = ctype_digit((string) $name) ? (int) $name : (string) $name;

        return $gender . '|' . $key;
    }

    /**
     * @param array{nickname:?string, platform:?string}|null $hit
     */
    private function build(?array $hit, ?string $name, ?string $memberPlatform): string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return '-';
        }

        // 이탈 처리된 회원: 번호표가 "이탈1234" 형태로 바뀌어 있다. "N호" 대신 `닉네임(플랫폼)` 으로 표시한다.
        // 체크인 명단과 연결되지 않으면 구분용으로 전화번호 뒤 4자리를 붙인다.
        if (str_starts_with($name, '이탈')) {
            $nick = trim((string) ($hit['nickname'] ?? ''));
            if ($nick !== '') {
                $platform = $this->platformLabel($hit['platform'] ?? $memberPlatform);

                return $nick . ($platform !== '' ? "({$platform})" : '');
            }
            $tail = substr($name, strlen('이탈'));
            $tail = strstr($tail, '-', true) ?: $tail;

            return '이탈자' . ($tail !== '' ? "({$tail})" : '');
        }

        $ticket = $name . '호';
        $nick   = trim((string) ($hit['nickname'] ?? ''));
        if ($hit === null || $nick === '' || ! ctype_digit($name)) {
            return $ticket;
        }

        $platform = $this->platformLabel($hit['platform'] ?? $memberPlatform);

        return $nick . ($platform !== '' ? "({$platform})" : '') . '_' . $ticket;
    }

    private function platformLabel(?string $platform): string
    {
        return Member::platformLabel($platform) ?? '';
    }
}
