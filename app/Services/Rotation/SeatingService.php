<?php

namespace App\Services\Rotation;

use App\Events\EventClosed;
use App\Jobs\SendCloseVotingReportJob;
use App\Models\EventRound;
use App\Models\EventRoster;
use App\Models\Member;
use App\Models\RotationSeat;
use App\Models\RotationTable;
use App\Models\Vote;
use App\Services\TelegramNotifier;
use Exception;
use Illuminate\Support\Facades\DB;

/**
 * 좌석 배정 / 로테이션 진행 도메인 서비스.
 *
 * 좌석 보드/배치(seating*), 턴 진행·되돌리기(rotate*), 투표 시작/마감(openVoting/closeVoting),
 * 마감 리포트 전송을 담당한다. (RotationService 에서 분리)
 */
class SeatingService
{
    /** @var array<string, mixed> 기본 응답 메시지 템플릿 */
    protected array $returnMsg = [];

    public function __construct(
        protected MatchService $matchService,
        protected RosterService $rosterService,
    ) {
        $this->returnMsg = helpersDefaultMessage();
    }

    /* ======================================================================
     | 좌석 배정 (단일 화면)
     * ==================================================================== */

    /**
     * 실시간 연결이 끊겼을 때 좌석 전체를 조회하지 않고 화면 갱신 여부를 판단한다.
     *
     * @return array{event_status:string,current_round:int,rotation_limit:?int,is_after_closed:bool,closing_key:?int}
     */
    public function seatingState(?EventRound $event): array
    {
        return [
            'event_status'    => $event?->status ?? EventRound::STATUS_PENDING,
            'current_round'   => (int) ($event?->current_round ?? 0),
            'rotation_limit'  => $event?->rotation_limit,
            'is_after_closed' => $event !== null && $event->isAfterClosed(),
            'closing_key'     => $event?->isClosing() ? $event->closing_at->timestamp : null,
        ];
    }

    /**
     * 행사·턴 기준 테이블 그리드 데이터 + 로테이션 메타 정보.
     * 턴 레코드가 아직 없으면 빈 좌석으로 표시한다. (좌석 추가 시 자동 생성)
     *
     * @return array{
     *     tables: array<int, array<string, mixed>>,
     *     meta: array{event_status:string, table_count:int, current_round:int, is_last:bool, is_closed:bool}
     * }
     */
    public function seatingBoard(int $eventId, int $roundNo): array
    {
        $event        = EventRound::find($eventId);
        $state        = $this->seatingState($event);
        $eventStatus  = $state['event_status'];
        $currentRound = $state['current_round'];

        // roundNo < 0 이면 "현재 턴"을 본다. (URL 직접 진입 시)
        if ($roundNo < 0) {
            $roundNo = $currentRound;
        }

        // 테이블 목록 (오름차순). 남자 이동 공식의 기준.
        $tables     = RotationTable::where('event_id', $eventId)
            ->orderBy('table_no')
            ->get();
        $tableCount = $tables->count();
        $tableNos   = $tables->pluck('table_no')->map(fn ($n) => (int) $n)->all();

        // 이 행사의 기준(홈) 좌석 전부 로드. (입장등록 전 좌석은 회원이 없고 체크인 명단만 연결돼 있다)
        $seats = RotationSeat::with(['member', 'roster:id,gender', 'table:id,table_no'])
            ->where('event_id', $eventId)
            ->get();

        // 각 기준 좌석을, 보고 있는 턴(roundNo)의 실제 테이블 번호로 매핑해 테이블별로 묶는다.
        // roundNo <= 0 (기준자리 편집 뷰)이면 홈 테이블 그대로 보여준다.
        $viewRound  = $roundNo <= 0 ? 1 : $roundNo; // 1턴 = 기준자리 그대로
        $seatedNoOf = function (RotationSeat $seat) use ($viewRound, $tableNos): int {
            $homeNo = (int) ($seat->table?->table_no ?? 0);
            if ($homeNo === 0) {
                return 0;
            }

            return EventRound::seatedTableNoFor(
                round: $viewRound,
                isFemale: $seat->personGender() === Member::GENDER_FEMALE,
                homeTableNo: $homeNo,
                tableNos: $tableNos,
            );
        };
        // 입장등록한 회원은 칩으로 보여주고, 체크인만 한 사람(입장등록 전)은 테이블별 인원 수로만 센다.
        $seatingsByTableNo = $seats->filter(fn (RotationSeat $s): bool => $s->member !== null)->groupBy($seatedNoOf);
        $pendingByTableNo  = $seats->filter(fn (RotationSeat $s): bool => $s->member === null)->countBy($seatedNoOf);

        $labeler  = app(MemberLabelService::class);
        $labelMap = $labeler->labelMap($eventId);

        $tableData = $tables->map(function (RotationTable $table) use ($seatingsByTableNo, $pendingByTableNo, $labeler, $labelMap) {
                $seatsHere = $seatingsByTableNo->get($table->table_no, collect());

                return [
                    'id'       => $table->id,
                    'table_no' => $table->table_no,
                    // 체크인했지만 아직 입장등록 전인 사람 수 (칩으로는 안 보이지만 자리는 차지한다)
                    'pending'  => (int) $pendingByTableNo->get($table->table_no, 0),
                    'members'  => $seatsHere->map(fn (RotationSeat $s) => [
                        'seating_id' => $s->id,
                        'member_id'  => $s->member_id,
                        'name'       => $s->member?->name,
                        'label'      => $labeler->label($labelMap, $s->member?->gender, $s->member?->name, $s->member?->platform),
                        'gender'     => $s->member?->gender,
                        'job'        => $s->member?->job,
                        'birth_year' => $s->member?->birth_year,
                    ])->values(),
                ];
            });

        return [
            'tables' => $tableData,
            'meta'   => $state + [
                'table_count'      => $tableCount,
                'view_round'       => $roundNo,
                // 마지막 턴 = 로테이션 횟수(지정 시) 또는 테이블 수.
                'max_round'        => $event?->maxRound($tableCount) ?? 0,
                'is_last'          => $event !== null && $event->isLastRound($tableCount, $currentRound),
                'is_voting'        => $eventStatus === EventRound::STATUS_VOTING,
                'is_closed'        => $eventStatus === EventRound::STATUS_CLOSED,
                // 매칭 시작(와인파티: 로테이션이 끝난 시점) · 행사 종료 시각 (요약 영역 표시용)
                'voting_opened_at' => $event?->voting_opened_at?->format('m/d H:i'),
                'closed_at'        => $event?->closedAtLabel(),
                // 1:1 로테이션 여부. 1:1은 매칭 선택을 '홈'에서 받으므로
                // 마지막 턴에서 '매칭 시작(V)' 없이 바로 '매칭 종료(X)'한다.
                'is_one_to_one'    => $event !== null && $event->isOneToOne(),
                // 1:1 매칭 종료 예약(결과 발표 대기) 여부 · 자동 종료 시각 · 남은 초
                'is_closing'        => $event !== null && $event->isClosing(),
                'closing_at'        => $event?->isClosing() ? $event->closing_at->format('H:i') : null,
                'closing_remaining' => $event?->closingRemainingSeconds(),
            ],
        ];
    }

    /**
     * 행사의 회원 목록 (셀렉트용).
     *
     * @return array<int, array<string, mixed>>
     */
    public function seatingMembers(int $eventId): array
    {
        $labeler  = app(MemberLabelService::class);
        $labelMap = $labeler->labelMap($eventId);

        return Member::where('event_id', $eventId)
            ->orderBy('name')
            ->get()
            ->map(fn (Member $m) => [
                'id'         => $m->id,
                'name'       => $m->name,
                'label'      => $labeler->label($labelMap, $m->gender, $m->name, $m->platform),
                'gender'     => $m->gender,
                'job'        => $m->job,
                'birth_year' => $m->birth_year,
            ])
            ->toArray();
    }

    /**
     * 테이블별 성비 요약 (기준/홈 좌석 기준).
     *  - 입장등록으로 좌석(rotation_seats)이 생긴 회원만 집계한다.
     *  - 체크인 화면에서 "어느 테이블에 남/여 몇 명" 을 빠르게 보고 자리 안내하는 용도.
     *
     * @return array<int, array{table_no:int, male:int, female:int, total:int}>
     */
    public function tableGenderRatios(int $eventId): array
    {
        $tables = RotationTable::where('event_id', $eventId)
            ->orderBy('table_no')
            ->get(['id', 'table_no']);

        // 입장등록한 회원의 좌석만 → 홈 테이블(rotation_table_id) 기준으로 성별 집계.
        $seats = RotationSeat::with('member:id,gender')
            ->registered()
            ->where('event_id', $eventId)
            ->get(['id', 'member_id', 'rotation_table_id']);

        // table_id => ['M'=>n, 'F'=>n]
        $byTableId = [];
        foreach ($seats as $seat) {
            $g = $seat->member?->gender;
            if ($g === null) { continue; }
            $tid = (int) $seat->rotation_table_id;
            if (! isset($byTableId[$tid])) { $byTableId[$tid] = ['M' => 0, 'F' => 0]; }
            if ($g === Member::GENDER_MALE) { $byTableId[$tid]['M']++; }
            elseif ($g === Member::GENDER_FEMALE) { $byTableId[$tid]['F']++; }
        }

        return $tables->map(function (RotationTable $t) use ($byTableId) {
            $counts = $byTableId[$t->id] ?? ['M' => 0, 'F' => 0];
            return [
                'table_no' => (int) $t->table_no,
                'male'     => $counts['M'],
                'female'   => $counts['F'],
                'total'    => $counts['M'] + $counts['F'],
            ];
        })->toArray();
    }

    /**
     * 기준(홈) 좌석 추가/이동. 회원당 1행이며, 이미 있으면 테이블만 옮긴다.
     * 여자는 이 테이블에 고정, 남자는 1턴 출발 테이블이 된다.
     *
     * @param object{event_id:int, rotation_table_id:int, member_id:int} $data
     */
    public function seatingUpsert(object $data): array
    {
        $returnMsg = $this->returnMsg;

        try {
            $eventId = (int) $data->event_id;

            // 종료(X)된 행사는 좌석(회원) 추가/이동을 막는다.
            $event = EventRound::find($eventId);
            if ($event === null) {
                throw new Exception('행사를 찾을 수 없습니다.');
            }
            if ($event->status === EventRound::STATUS_CLOSED) {
                throw new Exception('종료된 행사에는 회원을 추가할 수 없습니다.');
            }

            // 다른 행사의 테이블/회원이 섞여 들어오지 않도록 이 행사 소속인지 확인한다.
            $tableInEvent = RotationTable::where('id', (int) $data->rotation_table_id)
                ->where('event_id', $eventId)
                ->exists();
            if (! $tableInEvent) {
                throw new Exception('선택한 테이블이 이 행사의 테이블이 아닙니다. 화면을 새로고침한 뒤 다시 시도해 주세요.');
            }

            $memberInEvent = Member::where('id', (int) $data->member_id)
                ->where('event_id', $eventId)
                ->exists();
            if (! $memberInEvent) {
                throw new Exception('선택한 회원이 이 행사의 참가자가 아닙니다. 화면을 새로고침한 뒤 다시 시도해 주세요.');
            }

            // 회원의 기준(홈) 자리를 upsert. 이미 있으면 테이블만 갱신(이동). (테이블은 좌석에만 저장한다)
            $seat = RotationSeat::firstOrNew([
                'event_id'  => $eventId,
                'member_id' => (int) $data->member_id,
            ]);

            // 이 회원이 이미 자리에 앉아 있었는지 (아래에서 명단 좌석을 이어받아도 "새로 합류"로 본다)
            $alreadySeated = $seat->exists;

            // 좌석이 새로 생기면 같은 번호표의 체크인 명단과 연결한다. (명단이 이미 다른 좌석을 가지면 그 좌석을 쓴다)
            if (! $alreadySeated) {
                $member = Member::find((int) $data->member_id, ['id', 'gender', 'name']);
                $roster = $member !== null && ctype_digit((string) $member->name)
                    ? EventRoster::where('event_id', $eventId)->where('gender', $member->gender)->where('ticket_no', (int) $member->name)->first()
                    : null;
                if ($roster !== null) {
                    $seat = RotationSeat::where('event_roster_id', $roster->id)->first() ?? $seat;
                    $seat->event_id        = $eventId;
                    $seat->event_roster_id = $roster->id;
                    $seat->member_id       = (int) $data->member_id;
                }
            }

            // 로테이션이 시작된 뒤 기존 회원의 기준자리를 옮기면, 현재 턴의 자리가 즉시 바뀌어 상대가 뒤섞인다.
            // 새로 합류하는 회원의 배정은 허용하고, 이미 배정된 회원의 테이블 변경만 막는다.
            if ($alreadySeated
                && (int) $seat->rotation_table_id !== (int) $data->rotation_table_id
                && (int) $event->current_round > 0) {
                throw new Exception("로테이션이 진행 중({$event->current_round}턴)이라 이미 배정된 회원의 자리는 옮길 수 없습니다. 먼저 로테이션을 0턴으로 되돌려 주세요.");
            }

            $seat->rotation_table_id = (int) $data->rotation_table_id;
            $seat->save();

            $returnMsg = helpersSuccessMessage();
        } catch (\Throwable $th) {
            $returnMsg = helpersFailMessage($th->getMessage());
        }

        return $returnMsg;
    }

    /**
     * 0턴 테이블 최적화: 체크인한 참가자의 기준(홈) 테이블을 성별마다 고르게 다시 배정한다.
     *
     * 여자는 고정, 남자는 매 턴 +1 이동하므로 "여자(남자)가 없는 테이블"이 서로 붙어 있으면 상대 성별이
     * 연속으로 쉬게 된다. 그래서 문제가 있는 성별만 균등 분배(인원 k 일 때 j번째 테이블 = floor((j+1)k/T) - floor(jk/T))로 바꿔
     * 빈 테이블을 떨어뜨린다. 균등 분배를 한 칸씩 돌린 배치 중 지금과 가장 많이 겹치는 것을 고르고,
     * 지금 앉은 사람은 그대로 두고 넘치는 사람만 가장 가까운 빈자리로 옮겨 이동 인원을 최소로 한다. (arrangeTargetCounts)
     * 테이블은 지우지 않으므로 늦게 오는 사람은 빈 홈 자리에 넣으면 된다.
     *
     * @param bool $apply false 면 미리보기만 하고 저장하지 않는다.
     * @return array<string, mixed>
     */
    public function autoArrange(int $eventId, bool $apply): array
    {
        try {
            $event = EventRound::findOrFail($eventId);
            if ((int) $event->current_round > 0) {
                throw new Exception('로테이션이 시작된 뒤에는 테이블 최적화를 할 수 없습니다. 0턴에서만 가능합니다.');
            }
            if ($event->status === EventRound::STATUS_CLOSED) {
                throw new Exception('종료된 행사는 테이블 최적화를 할 수 없습니다.');
            }

            $tables = RotationTable::where('event_id', $eventId)->orderBy('table_no')->get(['id', 'table_no']);
            if ($tables->isEmpty()) {
                throw new Exception('테이블이 없습니다. 먼저 테이블을 만들어 주세요.');
            }
            $tableIds   = $tables->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
            $tableNos   = $tables->pluck('table_no')->map(fn ($no) => (int) $no)->values()->all();
            $indexById  = array_flip($tableIds);
            $tableCount = count($tableIds);

            // 배정 대상(참가자) = 이 행사의 기준 좌석 전부. (테이블은 좌석에만 저장한다)
            //  - 입장등록한 회원의 좌석 + 체크인만 한(입장등록 전) 사람의 좌석 모두 포함.
            //  - 자리에서 뺐거나 이탈한 사람은 좌석이 없으므로 자연히 빠진다.
            $tableIdSet = array_flip($tableIds);

            /** @var list<array{key:string, gender:string, ticket:int, name:?string, table_id:int, seat:RotationSeat}> $participants */
            $participants = [];
            foreach (RotationSeat::with(['member:id,gender,name', 'roster:id,gender,ticket_no,name'])->where('event_id', $eventId)->get() as $seat) {
                if (! isset($tableIdSet[(int) $seat->rotation_table_id])) {
                    continue;
                }
                $ticket = $seat->member !== null && ctype_digit((string) $seat->member->name)
                    ? (int) $seat->member->name
                    : (int) ($seat->roster?->ticket_no ?? 0);

                $participants[] = [
                    'key'      => 's' . $seat->id,
                    'gender'   => $seat->personGender() === Member::GENDER_FEMALE ? Member::GENDER_FEMALE : Member::GENDER_MALE,
                    'ticket'   => $ticket,
                    'name'     => $seat->roster?->name,
                    'table_id' => (int) $seat->rotation_table_id,
                    'seat'     => $seat,
                ];
            }

            $newTableIdByKey = [];
            $perTable        = array_fill(0, $tableCount, [Member::GENDER_MALE => [], Member::GENDER_FEMALE => []]);

            foreach ([Member::GENDER_MALE, Member::GENDER_FEMALE] as $gender) {
                $people = array_values(array_filter($participants, fn (array $p): bool => $p['gender'] === $gender));
                $total  = count($people);
                if ($total === 0) {
                    continue;
                }
                if ($event->isOneToOne() && $total > $tableCount) {
                    $label = $gender === Member::GENDER_FEMALE ? '여자' : '남자';
                    throw new Exception("1:1 소개팅은 테이블당 같은 성별 1명이라 {$label} {$total}명을 테이블 {$tableCount}개에 앉힐 수 없습니다. 테이블을 먼저 추가해 주세요.");
                }

                // 성별마다 "테이블별 목표 인원"을 정하고, 지금 앉은 사람은 최대한 그 자리에 두고 넘치는 사람만 옮긴다.
                $current = array_fill(0, $tableCount, 0);
                foreach ($people as $p) {
                    $current[$indexById[$p['table_id']]]++;
                }
                $target = $this->arrangeTargetCounts($current, $total, $tableCount);

                // 테이블별로 번호표 순으로 남길 사람(목표 인원만큼)을 정하고, 나머지는 옮길 사람으로 모은다.
                usort($people, fn (array $a, array $b): int => [$indexById[$a['table_id']], $a['ticket']] <=> [$indexById[$b['table_id']], $b['ticket']]);
                $kept   = array_fill(0, $tableCount, 0);
                $movers = [];
                foreach ($people as $p) {
                    $j = $indexById[$p['table_id']];
                    if ($kept[$j] < $target[$j]) {
                        $kept[$j]++;
                        $newTableIdByKey[$p['key']] = $tableIds[$j];
                        $perTable[$j][$gender][]    = $p['ticket'];
                    } else {
                        $movers[] = $p;
                    }
                }

                // 옮길 사람은 자리가 빈 테이블 중 가장 가까운 곳(순환 거리)으로 보낸다. (가까운 이동이 현장에서 덜 헷갈린다)
                foreach ($movers as $p) {
                    $from = $indexById[$p['table_id']];
                    $best = null;
                    for ($j = 0; $j < $tableCount; $j++) {
                        if ($kept[$j] >= $target[$j]) {
                            continue;
                        }
                        $dist = min(abs($j - $from), $tableCount - abs($j - $from));
                        if ($best === null || $dist < $best[1]) {
                            $best = [$j, $dist];
                        }
                    }
                    $j = $best[0];
                    $kept[$j]++;
                    $newTableIdByKey[$p['key']] = $tableIds[$j];
                    $perTable[$j][$gender][]    = $p['ticket'];
                }
                foreach (array_keys($perTable) as $j) {
                    sort($perTable[$j][$gender]);
                }
            }

            $tableNoById = array_combine($tableIds, $tableNos);

            // 1:1 은 번호표 = 테이블 번호로 운영하므로, 옮기는 사람의 번호표도 새 테이블 번호로 바꾼다.
            // (그 번호를 같은 성별의 다른 사람이 이미 쓰고 있으면 번호표는 그대로 두고 테이블만 옮긴다)
            // 번호표 변경은 체크인 화면과 같은 RosterService::rosterSetTicket 으로 한다. (명단 + 입장등록 회원 번호 함께)
            $newTicketByKey = [];
            if ($event->isOneToOne()) {
                foreach ($participants as $p) {
                    $newId    = $newTableIdByKey[$p['key']] ?? null;
                    $rosterId = $p['seat']->event_roster_id !== null ? (int) $p['seat']->event_roster_id : null;
                    if ($newId === null || $newId === $p['table_id'] || $rosterId === null) {
                        continue;
                    }
                    $wanted = (int) $tableNoById[$newId];
                    if ($wanted !== $p['ticket'] && ! $this->rosterService->ticketTaken($eventId, $p['gender'], $wanted, $rosterId)) {
                        $newTicketByKey[$p['key']] = $wanted;
                        $j                         = $indexById[$newId];
                        $list                      = array_values(array_diff($perTable[$j][$p['gender']], [$p['ticket']]));
                        $list[]                    = $wanted;
                        sort($list);
                        $perTable[$j][$p['gender']] = $list;
                    }
                }
            }

            $moves = [];
            foreach ($participants as $p) {
                $newId = $newTableIdByKey[$p['key']] ?? null;
                if ($newId !== null && $newId !== $p['table_id']) {
                    $moves[] = [
                        'gender'        => $p['gender'],
                        'ticket_no'     => $p['ticket'],
                        'new_ticket_no' => $newTicketByKey[$p['key']] ?? null, // null = 번호표는 그대로
                        'name'          => $p['name'],
                        'from'          => $tableNoById[$p['table_id']] ?? null,
                        'to'            => $tableNoById[$newId],
                    ];
                }
            }
            usort($moves, fn (array $a, array $b): int => [$a['gender'] === Member::GENDER_MALE ? 0 : 1, $a['ticket_no']] <=> [$b['gender'] === Member::GENDER_MALE ? 0 : 1, $b['ticket_no']]);
            $moved = count($moves);

            $tableRows = [];
            foreach ($tableNos as $j => $tableNo) {
                $tableRows[] = [
                    'table_no' => $tableNo,
                    'male'     => $perTable[$j][Member::GENDER_MALE],
                    'female'   => $perTable[$j][Member::GENDER_FEMALE],
                ];
            }

            $warnings = $this->adjacentEmptyWarnings(
                $tableNos,
                array_map(fn (array $row): int => count($row['male']), $tableRows),
                array_map(fn (array $row): int => count($row['female']), $tableRows),
            );

            // 지금(정리 전) 배치에서 테이블 최적화가 필요한지: 성별마다 테이블별 인원 차이가 2명 이상이거나,
            // 한 성별이 없는 테이블이 붙어 있어 상대 성별이 연속으로 쉬는 경우. 정리로 실제 이동이 생길 때만 필요로 본다.
            $currentCounts = [Member::GENDER_MALE => array_fill(0, $tableCount, 0), Member::GENDER_FEMALE => array_fill(0, $tableCount, 0)];
            foreach ($participants as $p) {
                $currentCounts[$p['gender']][$indexById[$p['table_id']]]++;
            }
            $reasons = [];
            foreach ([Member::GENDER_MALE => '남자', Member::GENDER_FEMALE => '여자'] as $gender => $label) {
                $counts = $currentCounts[$gender];
                if ($this->isUnevenCounts($counts)) {
                    $reasons[] = "{$label} 인원이 테이블마다 고르지 않습니다. (테이블당 최소 " . min($counts) . '명 · 최대 ' . max($counts) . '명)';
                }
            }
            $reasons = array_merge($reasons, $this->adjacentEmptyWarnings($tableNos, $currentCounts[Member::GENDER_MALE], $currentCounts[Member::GENDER_FEMALE]));
            $needed  = $moved > 0 && $reasons !== [];

            if ($apply) {
                DB::transaction(function () use ($participants, $newTableIdByKey, $newTicketByKey): void {
                    foreach ($participants as $p) {
                        $newId = $newTableIdByKey[$p['key']] ?? null;
                        if ($newId !== null && $newId !== $p['table_id']) {
                            $p['seat']->rotation_table_id = $newId;
                            $p['seat']->save();
                        }
                    }
                    // 번호표 변경 (하나라도 실패하면 테이블 이동까지 전부 되돌린다)
                    foreach ($participants as $p) {
                        if (! isset($newTicketByKey[$p['key']])) {
                            continue;
                        }
                        $r = $this->rosterService->rosterSetTicket((int) $p['seat']->event_roster_id, $newTicketByKey[$p['key']]);
                        if (! ($r['isSuccess'] ?? false)) {
                            throw new Exception('번호표 변경에 실패해 최적화를 되돌렸습니다. (' . ($r['msg'] ?? '') . ')');
                        }
                    }
                });

                // 참가자 화면(내 테이블·이번 턴 상대)이 새로고침 없이 바로 바뀌도록 알린다.
                if ($moved > 0) {
                    broadcast(new \App\Events\RotationUpdated($eventId));
                }
            }

            $renumbered      = count($newTicketByKey) > 0 ? ', 번호표 ' . count($newTicketByKey) . '명 변경' : '';
            $res             = helpersSuccessMessage($apply ? "테이블을 최적화했습니다. ({$moved}명 이동{$renumbered})" : "미리보기입니다. {$moved}명이 이동합니다.");
            $res['applied']  = $apply;
            $res['moved']    = $moved;
            $res['moves']    = $moves;
            $res['tables']   = $tableRows;
            $res['warnings'] = $warnings;
            // 정리 전(현재) 배치 진단 — 로테이션 시작 전에 테이블 최적화를 권할지 판단한다.
            $res['needed']   = $needed;
            $res['reasons']  = $reasons;

            return $res;
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /**
     * 테이블 최적화의 성별별 "테이블별 목표 인원"을 정한다. (이동 인원을 최소로)
     *
     * - 지금 배치에 문제가 없으면(테이블별 차이 1명 이하 + 빈 테이블이 붙어 있지 않음) 그대로 둔다. → 0명 이동
     * - 문제가 있으면 균등 분배(j번째 = floor((j+1)k/T) - floor(jk/T))를 한 칸씩 돌려 본 T가지 중,
     *   지금 인원과 가장 많이 겹치는(= 옮길 사람이 가장 적은) 배치를 고른다. 균등 분배라 빈 테이블은 최대한 떨어진다.
     *
     * @param  list<int>  $current  테이블별 현재 인원 (table_no 오름차순)
     * @return list<int>
     */
    private function arrangeTargetCounts(array $current, int $total, int $tableCount): array
    {
        if (! $this->isUnevenCounts($current) && $this->findAdjacentEmpty($current) === null) {
            return $current;
        }

        $base = [];
        for ($j = 0; $j < $tableCount; $j++) {
            $base[] = intdiv(($j + 1) * $total, $tableCount) - intdiv($j * $total, $tableCount);
        }

        $best      = $base;
        $bestMoves = PHP_INT_MAX;
        for ($shift = 0; $shift < $tableCount; $shift++) {
            $candidate = [];
            $moves     = 0;
            for ($j = 0; $j < $tableCount; $j++) {
                $candidate[] = $base[($j + $shift) % $tableCount];
                $moves      += max(0, $current[$j] - $candidate[$j]);
            }
            if ($moves < $bestMoves) {
                $best      = $candidate;
                $bestMoves = $moves;
            }
        }

        return $best;
    }

    /**
     * 한 성별이 없는 테이블이 (순환 기준으로) 바로 붙어 있으면 상대 성별이 연속으로 쉬게 된다는 경고를 만든다.
     * 성별마다 처음 발견한 한 쌍만 알린다. 테이블이 2개 이하이거나 그 성별이 아무도 없으면 판단하지 않는다.
     *
     * @param  list<int>  $tableNos      테이블 번호 (table_no 오름차순 = 이동 순서)
     * @param  list<int>  $maleCounts    테이블별 남자 수 (같은 순서)
     * @param  list<int>  $femaleCounts  테이블별 여자 수 (같은 순서)
     * @return list<string>
     */
    private function adjacentEmptyWarnings(array $tableNos, array $maleCounts, array $femaleCounts): array
    {
        $warnings = [];

        foreach ([['여자', '남자', $femaleCounts], ['남자', '여자', $maleCounts]] as [$label, $other, $counts]) {
            $pair = $this->findAdjacentEmpty($counts);
            if ($pair !== null) {
                $warnings[] = "{$label} 없는 테이블이 붙어 있어 {$other} 참가자가 연속으로 쉴 수 있습니다. ({$tableNos[$pair[0]]}번·{$tableNos[$pair[1]]}번)";
            }
        }

        return $warnings;
    }

    /**
     * 테이블별 인원 차이가 2명 이상인지. (그 성별이 아무도 없으면 false)
     *
     * @param  list<int>  $counts  테이블별 인원 (table_no 오름차순)
     */
    private function isUnevenCounts(array $counts): bool
    {
        return array_sum($counts) > 0 && max($counts) - min($counts) > 1;
    }

    /**
     * 인원 0명인 테이블이 (마지막 → 첫 번째 순환 포함) 바로 붙어 있는 첫 쌍의 위치. 없으면 null.
     * 테이블이 2개 이하이거나 그 성별이 아무도 없으면 판단하지 않는다.
     *
     * @param  list<int>  $counts  테이블별 인원 (table_no 오름차순)
     * @return array{0:int, 1:int}|null
     */
    private function findAdjacentEmpty(array $counts): ?array
    {
        $tableCount = count($counts);
        if ($tableCount <= 2 || array_sum($counts) === 0) {
            return null;
        }
        $empty = array_keys(array_filter($counts, fn (int $c): bool => $c === 0));
        for ($i = 0, $n = count($empty); $n > 1 && $i < $n; $i++) {
            $next = $empty[($i + 1) % $n];
            if (($next - $empty[$i] + $tableCount) % $tableCount === 1) {
                return [$empty[$i], $next];
            }
        }

        return null;
    }

    /**
     * 테이블 추가 (로테이션 진행 중에도 안전).
     *  - $tableNo 가 없으면 마지막 번호 뒤로 $count 개를 붙인다.
     *  - $tableNo 가 있으면 그 번호 1개를 만든다. (예: 3번을 지웠다가 다시 3번을 중간에 넣기)
     *
     * 남자의 t턴 자리 = (홈 순서 + t-1) % 테이블 수 로 계산하므로, 진행 중(2턴 이상)에 테이블이 늘거나 순서가 바뀌면
     * 남자들의 현재 자리가 한꺼번에 어긋난다. 그래서 추가 직전 각 남자가 지금 앉은 테이블을 기억해 두고,
     * 새 테이블 순서에서도 같은 테이블에 앉도록 홈 테이블을 다시 계산해 저장한다. (여자는 고정이라 그대로)
     *  - 로테이션 횟수(rotation_limit)는 그대로 둔다. 비워 둔 행사는 총 턴 수가 늘어난다.
     *  - 입장등록 전(체크인만 한) 남자의 좌석도 같은 방식으로 맞춘다.
     *
     * @return array<string, mixed>
     */
    public function tableAdd(int $eventId, int $count = 1, ?int $tableNo = null): array
    {
        try {
            $count = $tableNo !== null ? 1 : max(1, min(20, $count));

            $res = DB::transaction(function () use ($eventId, $count, $tableNo): array {
                $event = EventRound::lockForUpdate()->find($eventId);
                if ($event === null) {
                    throw new Exception('행사를 찾을 수 없습니다.');
                }
                if ($event->status === EventRound::STATUS_CLOSED) {
                    throw new Exception('종료된 행사에는 테이블을 추가할 수 없습니다.');
                }

                $tables = RotationTable::where('event_id', $eventId)->orderBy('table_no')->get(['id', 'table_no']);
                $oldIds = $tables->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
                $maxNo  = (int) ($tables->max('table_no') ?? 0);

                if ($tableNo !== null) {
                    if ($tableNo < 1 || $tableNo > 999) {
                        throw new Exception('테이블 번호는 1~999 사이로 입력해 주세요.');
                    }
                    if ($tables->contains(fn (RotationTable $t): bool => (int) $t->table_no === $tableNo)) {
                        throw new Exception("{$tableNo}번 테이블은 이미 있습니다.");
                    }
                    $nos = [$tableNo];
                } else {
                    $nos = range($maxNo + 1, $maxNo + $count);
                }

                // 추가 직전, 각 기준 좌석의 남자가 지금(현재 턴) 앉아 있는 테이블 id.
                $round    = (int) $event->current_round;
                $oldCount = count($oldIds);
                $idxOf    = array_flip($oldIds);
                $curOf    = fn (int $homeId): int => $oldIds[($idxOf[$homeId] + max(1, $round) - 1) % $oldCount];

                foreach ($nos as $no) {
                    RotationTable::create(['event_id' => $eventId, 'table_no' => $no]);
                }
                $newIds   = RotationTable::where('event_id', $eventId)->orderBy('table_no')->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
                $newCount = count($newIds);
                $newIdxOf = array_flip($newIds);

                // 2턴 이상 진행 중이면 남자들의 현재 자리를 유지하도록 홈 테이블을 다시 계산한다. (0·1턴은 홈 = 현재 자리라 그대로)
                if ($round >= 2 && $oldCount > 0) {
                    $newHomeId = fn (int $homeId): int => $newIds[((($newIdxOf[$curOf($homeId)] - ($round - 1)) % $newCount) + $newCount) % $newCount];

                    // 입장등록 전(체크인만 한) 남자의 좌석도 함께 맞춘다. (테이블은 좌석에만 저장한다)
                    RotationSeat::with(['member:id,gender', 'roster:id,gender'])->where('event_id', $eventId)->get()
                        ->each(function (RotationSeat $s) use ($idxOf, $newHomeId): void {
                            if ($s->personGender() === Member::GENDER_FEMALE || ! isset($idxOf[(int) $s->rotation_table_id])) {
                                return;
                            }
                            $s->rotation_table_id = $newHomeId((int) $s->rotation_table_id);
                            $s->save();
                        });
                }

                return helpersSuccessMessage(
                    (count($nos) === 1 ? "{$nos[0]}번 테이블을" : "{$nos[0]}~" . end($nos) . "번 테이블 {$count}개를") . ' 추가했습니다.'
                    . ($round >= 2 ? ' 남자들의 현재 자리는 그대로 유지됩니다.' : '')
                );
            });

            broadcast(new \App\Events\RotationUpdated($eventId));

            return $res;
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /**
     * 빈 테이블 삭제 (로테이션 진행 중에도 안전).
     *
     * 턴별 자리는 저장하지 않고 "홈 테이블 순서 + 현재 턴"으로 계산하므로, 테이블이 하나 빠지면 순서가 바뀌어
     * 남자들의 현재 자리가 한꺼번에 어긋난다. 그래서 삭제 직전의 현재 턴 자리를 기준으로 남자들의 홈 테이블을
     * 새 테이블 순서에 맞게 다시 계산해 저장한다. (현재 턴의 자리·이후 진행이 그대로 이어진다)
     *
     *  - 지금 이 테이블에 앉아 있는 사람(여자 홈 · 현재 턴에 앉은 남자, 입장등록 전 체크인한 사람 포함)이 있으면 삭제할 수 없다.
     *  - 삭제 후 마지막 턴(테이블 수·로테이션 횟수)이 현재 턴보다 작아지면 삭제하지 않는다.
     *  - 입장등록 전(체크인만 한) 남자의 좌석도 같은 방식으로 맞춘다.
     *
     * @return array<string, mixed>
     */
    public function tableDelete(int $eventId, int $tableId): array
    {
        try {
            $res = DB::transaction(function () use ($eventId, $tableId): array {
                $event = EventRound::lockForUpdate()->find($eventId);
                if ($event === null) {
                    throw new Exception('행사를 찾을 수 없습니다.');
                }
                if ($event->status === EventRound::STATUS_CLOSED) {
                    throw new Exception('종료된 행사의 테이블은 삭제할 수 없습니다.');
                }

                $oldIds = RotationTable::where('event_id', $eventId)->orderBy('table_no')->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
                $xIdx   = array_search($tableId, $oldIds, true);
                if ($xIdx === false) {
                    throw new Exception('이 행사의 테이블이 아닙니다. 화면을 새로고침한 뒤 다시 시도해 주세요.');
                }
                $oldCount = count($oldIds);
                if ($oldCount <= 1) {
                    throw new Exception('마지막 하나 남은 테이블은 삭제할 수 없습니다.');
                }
                $newCount = $oldCount - 1;
                $newIds   = array_values(array_filter($oldIds, fn (int $id): bool => $id !== $tableId));

                $currentRound = (int) $event->current_round;
                $limit        = (int) ($event->rotation_limit ?? 0);
                $newMax       = $limit > 0 ? min($limit, $newCount) : $newCount;
                if ($currentRound > $newMax) {
                    throw new Exception("현재 {$currentRound}턴이라 테이블을 삭제하면 마지막 턴({$newMax}턴)을 넘어섭니다. 삭제할 수 없습니다.");
                }

                $round = max(1, $currentRound);
                $idxOf = array_flip($oldIds);
                // 현재 턴에 이 홈 테이블의 사람이 앉아 있는 자리(옛 순서 인덱스). 여자는 고정.
                $seatedIdx = fn (bool $isFemale, int $homeTableId): int => $isFemale
                    ? $idxOf[$homeTableId]
                    : ($idxOf[$homeTableId] + $round - 1) % $oldCount;

                // 기준 좌석 전부 (입장등록한 회원 + 체크인만 한 사람). 테이블은 좌석에만 저장한다.
                $seats = RotationSeat::with(['member:id,gender', 'roster:id,gender'])->where('event_id', $eventId)->get()
                    ->filter(fn (RotationSeat $s): bool => isset($idxOf[(int) $s->rotation_table_id]));

                $occupants = $seats->filter(fn (RotationSeat $s): bool => $seatedIdx($s->personGender() === Member::GENDER_FEMALE, (int) $s->rotation_table_id) === $xIdx)->count();
                if ($occupants > 0) {
                    throw new Exception("이 테이블에는 지금 앉은 사람이 {$occupants}명 있어 삭제할 수 없습니다. 빈 테이블만 삭제할 수 있어요.");
                }

                // 남자: 새 테이블 순서에서도 현재 턴에 같은 테이블에 앉도록 홈 테이블을 다시 계산한다. (여자는 고정이라 그대로)
                $newHomeId = function (int $homeTableId) use ($seatedIdx, $xIdx, $newIds, $newCount, $round): int {
                    $cur    = $seatedIdx(false, $homeTableId);
                    $newCur = $cur > $xIdx ? $cur - 1 : $cur;

                    return $newIds[((($newCur - ($round - 1)) % $newCount) + $newCount) % $newCount];
                };

                foreach ($seats as $s) {
                    if ($s->personGender() === Member::GENDER_FEMALE) {
                        continue;
                    }
                    $s->rotation_table_id = $newHomeId((int) $s->rotation_table_id);
                    $s->save();
                }

                if ($limit > $newCount) {
                    $event->rotation_limit = $newCount;
                    $event->save();
                }

                RotationTable::where('event_id', $eventId)->where('id', $tableId)->delete();

                return helpersSuccessMessage('빈 테이블을 삭제했습니다.' . ($currentRound > 0 ? ' 남자들의 현재 자리는 그대로 유지됩니다.' : ''));
            });

            broadcast(new \App\Events\RotationUpdated($eventId));

            return $res;
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    public function seatingDelete(int $id): array
    {
        $returnMsg = $this->returnMsg;

        try {
            $seat = RotationSeat::find($id);
            if (!$seat) {
                throw new Exception('좌석을 찾을 수 없습니다.');
            }

            // 종료(X)된 행사의 좌석은 매칭 결과·기록 확인에 쓰이므로 지우지 못하게 한다.
            $event = EventRound::find($seat->event_id);
            if ($event !== null && $event->status === EventRound::STATUS_CLOSED) {
                throw new Exception('종료된 행사의 좌석은 삭제할 수 없습니다. 필요하면 종료를 되돌린 뒤 삭제해 주세요.');
            }

            $seat->delete();

            $returnMsg = helpersSuccessMessage();
        } catch (\Throwable $th) {
            $returnMsg = helpersFailMessage($th->getMessage());
        }

        return $returnMsg;
    }

    /**
     * 로테이션 진행: 현재 턴(event_rounds.current_round)을 +1 한다.
     *
     * 턴별 좌석은 저장하지 않고 기준자리 + current_round 로 계산하므로,
     * 여기서는 좌석을 복제하지 않고 턴 번호만 올리면 된다.
     *
     * 규칙(계산은 EventRound::seatedTableNoFor):
     * - 1턴은 기준자리 그대로. 2턴부터 남자만 +1 이동(마지막→첫번째 순환), 여자 고정.
     * - 마지막 턴은 EventRound::maxRound(): 로테이션 횟수를 지정했으면 그 턴, 아니면 테이블 수(N턴).
     *
     * 최초 진행(current_round 0→1) 시 행사 상태를 '진행(S)'으로 전환한다.
     *
     * @param  int|null  $expectedRound  화면이 보던 현재 턴(낙관적 동시성). 서버의 현재 턴과 다르면 진행하지 않는다. null 이면 검사하지 않는다.
     * @return array{isSuccess:bool, message?:string, data?:array{round_no:int, is_last:bool, max_round:int}}
     */
    public function rotateProgress(int $eventId, ?int $expectedRound = null): array
    {
        $returnMsg = $this->returnMsg;

        try {
            $tableCount = RotationTable::where('event_id', $eventId)->count();
            if ($tableCount === 0) {
                throw new Exception('생성된 테이블이 없습니다. 먼저 테이블을 생성해주세요.');
            }

            // 최초 진행(0→1턴)이라면 기준자리가 하나라도 있어야 한다.
            $hasSeats = RotationSeat::registered()->where('event_id', $eventId)->exists();
            if (! $hasSeats) {
                throw new Exception('배정된 좌석이 없습니다. 먼저 회원을 테이블에 배정해주세요.');
            }

            [$nextRoundNo, $maxRound] = DB::transaction(function () use ($eventId, $tableCount, $expectedRound) {
                /** @var EventRound $event */
                $event = EventRound::lockForUpdate()->find($eventId);
                if ($event === null) {
                    throw new Exception('행사를 찾을 수 없습니다.');
                }

                // 대기(P)·진행(S)에서만 턴을 올린다. 매칭중(V)/종료(X)에서 진행하면 상태가 S 로 덮어써지므로 막는다.
                if ($event->status === EventRound::STATUS_VOTING) {
                    throw new Exception('매칭이 진행 중이라 로테이션을 진행할 수 없습니다. 턴을 수정하려면 먼저 "매칭 시작 취소"를 해주세요.');
                }
                if ($event->status === EventRound::STATUS_CLOSED) {
                    throw new Exception('종료된 행사는 로테이션을 진행할 수 없습니다. 필요하면 먼저 종료를 되돌려 주세요.');
                }

                // 화면이 보던 턴과 서버의 현재 턴이 다르면(이미 다른 곳에서 진행됨 · 연타) 진행하지 않는다.
                if ($expectedRound !== null && $expectedRound !== (int) $event->current_round) {
                    throw new Exception("이미 {$event->current_round}턴으로 진행되었습니다. 화면을 새로고침해 확인해 주세요.");
                }

                $next = (int) $event->current_round + 1;
                $max  = $event->maxRound($tableCount);

                // 마지막 턴(로테이션 횟수 또는 테이블 수)을 넘겨서 진행하지 않도록 상한을 둔다.
                if ($next > $max) {
                    throw new Exception("이미 마지막 턴({$max}턴)입니다. 더 이상 진행할 수 없습니다.");
                }

                $event->current_round = $next;
                $event->status        = EventRound::STATUS_STARTED;

                // 1:1 소개팅은 별도 "투표 시작(V)" 단계 없이 진행(S)부터 매칭 선택이 열린다.
                // 로테이션이 처음 시작되는 시점에 voting_opened_at 을 기록한다(이미 있으면 유지).
                if ($event->isOneToOne() && $event->voting_opened_at === null) {
                    $event->voting_opened_at = now();
                }

                $event->save();

                return [$next, $max];
            });

            $isLast = $nextRoundNo >= $maxRound;

            $returnMsg         = helpersSuccessMessage("{$nextRoundNo}턴으로 로테이션을 진행했습니다. (총 {$maxRound}턴)");
            $returnMsg['data'] = [
                'round_no'  => $nextRoundNo,
                'is_last'   => $isLast,
                'max_round' => $maxRound,
                'status'    => EventRound::STATUS_STARTED,
            ];

            // 참가자 홈을 실시간으로 갱신(새 턴 반영). 와인파티·1:1 공통.
            broadcast(new \App\Events\RotationUpdated($eventId));
        } catch (\Throwable $th) {
            $returnMsg = helpersFailMessage($th->getMessage());
        }

        return $returnMsg;
    }

    /**
     * 로테이션 되돌리기: 현재 턴(event_rounds.current_round)을 1 줄인다.
     *
     * 실수로 "로테이션 진행"을 한 번 더 눌렀을 때 직전 턴으로 복구한다.
     * 턴별 좌석을 저장하지 않으므로 숫자만 되돌리면 자리는 공식으로 다시 계산된다.
     *
     * - current_round 가 0 이면(아직 시작 전) 되돌릴 턴이 없다.
     * - 매칭중(V)/종료(X) 상태에서는 되돌리지 않는다. (매칭 단계로 넘어간 뒤이므로)
     * - 1→0 으로 되돌리면 로테이션 시작 전으로 간주해 상태를 대기(P)로 되돌린다.
     * - $toStart 가 true 면 한 턴씩이 아니라 바로 시작 전(0턴)으로 되돌린다. (좌석·메시지·투표는 그대로)
     *
     * @return array{isSuccess:bool, message?:string, data?:array{round_no:int, is_last:bool, max_round:int}}
     */
    public function rotateBack(int $eventId, bool $toStart = false): array
    {
        $returnMsg = $this->returnMsg;

        try {
            $tableCount = RotationTable::where('event_id', $eventId)->count();

            $maxRound = 0;
            $result   = DB::transaction(function () use ($eventId, $tableCount, $toStart, &$maxRound) {
                /** @var EventRound $event */
                $event = EventRound::lockForUpdate()->find($eventId);
                if ($event === null) {
                    throw new Exception('행사를 찾을 수 없습니다.');
                }

                if (in_array($event->status, [EventRound::STATUS_VOTING, EventRound::STATUS_CLOSED], true)) {
                    throw new Exception('매칭이 시작/종료된 뒤에는 로테이션을 되돌릴 수 없습니다.');
                }

                if ($event->isClosing()) {
                    throw new Exception('매칭 종료 예약을 먼저 취소해 주세요.');
                }

                $current = (int) $event->current_round;
                if ($current < 1) {
                    throw new Exception('되돌릴 턴이 없습니다. (아직 로테이션 시작 전)');
                }

                $prev                 = $toStart ? 0 : $current - 1;
                $event->current_round = $prev;

                // 1 → 0 이면 로테이션 시작 전으로 되돌아가므로 상태를 대기(P)로.
                // 로테이션 횟수도 초기화(테이블 수만큼)해 시작 전 상태로 완전히 되돌린다.
                // 1:1 은 진행 시 기록한 voting_opened_at 도 되돌린다.
                if ($prev === 0) {
                    $event->status         = EventRound::STATUS_PENDING;
                    $event->rotation_limit = null;
                    if ($event->isOneToOne()) {
                        $event->voting_opened_at = null;
                    }
                }

                // 횟수 초기화가 반영된 값으로 총 턴 수를 계산한다.
                $maxRound = $event->maxRound($tableCount);

                // 마지막 턴에서 벗어나면 애프터 마감을 풀어 결과를 숨긴다. (선택 기록은 투표처럼 그대로 둔다)
                // 마지막 턴으로 다시 오면 [애프터 선택 마감] 버튼이 다시 보인다.
                if ($event->isOneToOne() && $prev < $maxRound) {
                    $event->after_closed_at = null;
                }

                $event->save();

                return $prev;
            });

            $isLast = $maxRound > 0 && $result >= $maxRound;

            $returnMsg = helpersSuccessMessage(
                $result === 0
                    ? '로테이션을 시작 전(0턴)으로 되돌렸습니다. 로테이션 횟수도 초기화했어요.'
                    : "{$result}턴으로 되돌렸습니다.",
            );
            $returnMsg['data'] = [
                'round_no'  => $result,
                'is_last'   => $isLast,
                'max_round' => $maxRound,
                // 1→0 되돌림이면 대기(P), 그 외엔 진행(S) 유지.
                'status'    => $result === 0 ? EventRound::STATUS_PENDING : EventRound::STATUS_STARTED,
            ];

            broadcast(new \App\Events\RotationUpdated($eventId));
        } catch (\Throwable $th) {
            $returnMsg = helpersFailMessage($th->getMessage());
        }

        return $returnMsg;
    }

    /**
     * 로테이션 횟수(총 턴 수) 지정. 테이블 수와 상관없이 k턴에서 종료하도록 한다.
     *
     *  - null(빈 값): 테이블 수만큼 진행 (기본)
     *  - 1 ≤ k ≤ 테이블 수. (테이블 수를 넘기면 같은 상대를 다시 만남)
     *  - 로테이션 시작 전(0턴·대기)에만 바꿀 수 있다. 진행 중 변경은 참가자 안내·턴 계산이 흔들리므로 막는다.
     *    (시작 후 바꾸려면 '로테이션 되돌리기'로 0턴까지 되돌린 뒤 변경)
     *
     * @return array{isSuccess:bool, message?:string, data?:array{rotation_limit:?int, max_round:int, is_last:bool}}
     */
    public function setRotationLimit(int $eventId, ?int $limit): array
    {
        $returnMsg = $this->returnMsg;

        try {
            $tableCount = RotationTable::where('event_id', $eventId)->count();
            if ($tableCount === 0) {
                throw new Exception('생성된 테이블이 없습니다. 먼저 테이블을 생성해주세요.');
            }

            $event = DB::transaction(function () use ($eventId, $limit, $tableCount) {
                /** @var EventRound|null $event */
                $event = EventRound::lockForUpdate()->find($eventId);
                if ($event === null) {
                    throw new Exception('행사를 찾을 수 없습니다.');
                }
                if ((int) $event->current_round > 0 || $event->status !== EventRound::STATUS_PENDING) {
                    throw new Exception('로테이션 횟수는 로테이션 시작 전(0턴)에만 바꿀 수 있습니다.');
                }
                if ($limit !== null && ($limit < 1 || $limit > $tableCount)) {
                    throw new Exception("로테이션 횟수는 1~{$tableCount}턴(테이블 수) 사이로 입력해 주세요.");
                }

                // 테이블 수와 같으면 '지정 안 함'과 동일하므로 null 로 저장해 테이블 추가/삭제에도 자동으로 따라가게 한다.
                $event->rotation_limit = ($limit === null || $limit === $tableCount) ? null : $limit;
                $event->save();

                return $event;
            });

            $max = $event->maxRound($tableCount);

            $returnMsg = helpersSuccessMessage(
                $event->rotation_limit === null
                    ? "로테이션 횟수를 테이블 수만큼({$max}턴)으로 설정했습니다."
                    : "로테이션 횟수를 {$max}턴으로 설정했습니다.",
            );
            $returnMsg['data'] = [
                'rotation_limit' => $event->rotation_limit,
                'max_round'      => $max,
                'is_last'        => $event->isLastRound($tableCount),
            ];

            // 참가자 홈의 '마지막 로테이션' 표기가 바뀔 수 있으므로 갱신.
            broadcast(new \App\Events\RotationUpdated($eventId));
        } catch (\Throwable $th) {
            $returnMsg = helpersFailMessage($th->getMessage());
        }

        return $returnMsg;
    }

    /**
     * 투표 시작: 로테이션이 끝난 행사의 상태를 '투표중(V)'으로 전환한다.
     * 투표가 열린 시각(voting_opened_at)을 기록한다. (자동 마감 기준점)
     *
     * @return array{isSuccess:bool, message?:string}
     */
    public function openVoting(int $eventId): array
    {
        $returnMsg = $this->returnMsg;

        try {
            // 행사 행을 잠근 채 상태를 확인·전환한다. (더블클릭·동시 요청 시 시작 시각 재기록 방지)
            $event = DB::transaction(function () use ($eventId): EventRound {
                /** @var EventRound|null $locked */
                $locked = EventRound::lockForUpdate()->find($eventId);
                if ($locked === null) {
                    throw new Exception('행사를 찾을 수 없습니다.');
                }

                if ($locked->status === EventRound::STATUS_VOTING) {
                    throw new Exception('이미 매칭이 진행 중입니다.');
                }
                if ($locked->status === EventRound::STATUS_CLOSED) {
                    throw new Exception('이미 종료된 행사입니다. 다시 열려면 "종료 되돌리기"를 사용해 주세요.');
                }
                if ($locked->status === EventRound::STATUS_PENDING) {
                    throw new Exception('로테이션이 시작되지 않았습니다. 로테이션을 진행한 뒤 매칭을 시작해 주세요.');
                }

                $locked->status           = EventRound::STATUS_VOTING;
                $locked->voting_opened_at = now();
                $locked->save();

                return $locked;
            });

            // 참가자 화면을 실시간으로 갱신하여 '매칭하기' 탭을 바로 노출. 와인파티·1:1 공통.
            broadcast(new \App\Events\EventVotingOpened($event->id));

            $returnMsg         = helpersSuccessMessage('매칭을 시작했습니다.');
            $returnMsg['data'] = ['status' => EventRound::STATUS_VOTING];
        } catch (\Throwable $th) {
            $returnMsg = helpersFailMessage($th->getMessage());
        }

        return $returnMsg;
    }

    /**
     * 매칭 시작 취소 — 매칭중(V)인 행사를 진행(S)으로 되돌린다. (openVoting 의 역방향)
     *
     * 실수로 "매칭 시작"을 눌렀을 때 로테이션 진행 단계로 복구한다.
     * 그동안 쌓인 투표(event_votes)는 **그대로 유지**하고, voting_opened_at(자동 마감 기준점)만 비운다.
     * (다시 매칭 시작을 누르면 이어서 선택/수정할 수 있다.)
     *
     * 와인파티(wine) 전용이다. 1:1(one)은 V 단계 없이 진행(S)에서 바로 선택을 받으므로
     * 이 되돌리기 대상이 아니다. (진행 중 매칭 취소가 필요하면 로테이션 되돌리기를 쓴다)
     *
     * @return array{isSuccess:bool, msg?:string, data?:array{status:string}}
     */
    public function cancelVoting(int $eventId): array
    {
        $returnMsg = $this->returnMsg;

        try {
            DB::transaction(function () use ($eventId): void {
                /** @var EventRound $event */
                $event = EventRound::lockForUpdate()->find($eventId);
                if ($event === null) {
                    throw new Exception('행사를 찾을 수 없습니다.');
                }

                if ($event->status !== EventRound::STATUS_VOTING) {
                    throw new Exception('매칭중인 행사만 진행 상태로 되돌릴 수 있습니다.');
                }

                // 투표(매칭 데이터)는 지우지 않고 유지한다. 상태만 진행(S)으로 되돌린다.
                $event->status           = EventRound::STATUS_STARTED;
                $event->voting_opened_at = null;
                $event->save();
            });

            // 참가자 화면 복구: '매칭하기' 탭을 닫고 홈(로테이션 진행 화면)으로 되돌린다.
            broadcast(new \App\Events\RotationUpdated($eventId));

            $returnMsg         = helpersSuccessMessage('매칭 시작을 취소하고 진행 상태로 되돌렸습니다. (기존 투표는 유지)');
            $returnMsg['data'] = ['status' => EventRound::STATUS_STARTED];
        } catch (\Throwable $th) {
            $returnMsg = helpersFailMessage($th->getMessage());
        }

        return $returnMsg;
    }

    /**
     * 다른 관리자가 이미 예약했어도 예약 요청을 즉시 발표로 바꾸지 않는다.
     *
     * @return array{isSuccess:bool, msg?:string, data?:array<string, mixed>}
     */
    public function endMatching(int $eventId, string $action, ?int $minutes, ?int $expectedClosingAt): array
    {
        return match ($action) {
            'schedule' => $this->scheduleClosing($eventId, $minutes),
            'publish'  => $this->closeVoting($eventId, 'manual', $expectedClosingAt),
            default    => helpersFailMessage('매칭 종료 동작을 다시 확인해 주세요.'),
        };
    }

    private function ensureSameClosing(EventRound $event, ?int $expectedClosingAt): void
    {
        if (! $event->isClosing() || $event->closing_at->timestamp !== $expectedClosingAt) {
            throw new Exception('매칭 종료 예약이 변경되었거나 취소됐습니다. 최신 상태를 확인해 주세요.');
        }
    }

    /**
     * 1:1 매칭 종료 예약: closing_at 을 (지금 + 지정한 분)으로 기록하고 참가자 화면에 알린다.
     * 분은 1~10 으로 보정하며, 없으면 기본값(10분)이다.
     * 정해진 시각에 CloseVotingJob(지연 실행)과 rotation:close-pending(1분 주기 안전망)이 종료(X)로 전환한다.
     *
     * @return array{isSuccess:bool, msg?:string, data?:array<string, mixed>}
     */
    public function scheduleClosing(int $eventId, ?int $minutes = null): array
    {
        $returnMsg = $this->returnMsg;
        $minutes   = max(
            EventRound::CLOSING_MIN_MINUTES,
            min(EventRound::CLOSING_MAX_MINUTES, $minutes ?? EventRound::CLOSING_GRACE_MINUTES),
        );

        try {
            $event = DB::transaction(function () use ($eventId, $minutes): EventRound {
                /** @var EventRound|null $locked */
                $locked = EventRound::lockForUpdate()->find($eventId);
                if ($locked === null) {
                    throw new Exception('행사를 찾을 수 없습니다.');
                }

                if ($locked->status === EventRound::STATUS_CLOSED) {
                    throw new Exception('이미 종료된 행사입니다.');
                }

                if ($locked->isClosing()) {
                    throw new Exception('이미 매칭 종료가 예약된 행사입니다.');
                }

                if (! $locked->isOneToOne() || $locked->status !== EventRound::STATUS_STARTED || ! $locked->isLastRound()) {
                    throw new Exception('1:1 마지막 턴에서만 매칭 종료를 예약할 수 있습니다.');
                }

                $locked->closing_at = now()->addMinutes($minutes);
                $locked->save();

                return $locked;
            });

            // 참가자 홈에 카운트다운과 마지막 상대 선택 창을 띄운다.
            broadcast(new \App\Events\RotationUpdated($event->id));

            // 정해진 시각에 종료. (예약이 취소·변경됐으면 Job 이 알아서 건너뛴다)
            \App\Jobs\CloseVotingJob::dispatch($event->id)->delay($event->closing_at);

            $returnMsg         = helpersSuccessMessage("{$minutes}분 뒤 매칭이 종료되고 결과가 공개돼요.\n그동안 회원이 마지막 상대 선택을 마무리해요.");
            $returnMsg['data'] = ['status' => $event->status];
        } catch (\Throwable $th) {
            $returnMsg = helpersFailMessage($th->getMessage());
        }

        return $returnMsg;
    }

    /**
     * 매칭 종료 예약을 취소한다. closing_at 을 비우면 지연 Job·스케줄러가 더는 종료하지 않는다.
     *
     * @return array{isSuccess:bool, msg?:string, data?:array<string, mixed>}
     */
    public function cancelClosing(int $eventId, ?int $expectedClosingAt): array
    {
        $returnMsg = $this->returnMsg;

        try {
            DB::transaction(function () use ($eventId, $expectedClosingAt): void {
                /** @var EventRound|null $locked */
                $locked = EventRound::lockForUpdate()->find($eventId);
                if ($locked === null) {
                    throw new Exception('행사를 찾을 수 없습니다.');
                }

                $this->ensureSameClosing($locked, $expectedClosingAt);

                $locked->closing_at = null;
                $locked->save();
            });

            // 참가자 홈의 카운트다운을 걷고 마지막 상대 선택 창을 평소 상태로 돌린다.
            broadcast(new \App\Events\RotationUpdated($eventId));

            $returnMsg         = helpersSuccessMessage('매칭 종료 예약을 취소했습니다.');
            $returnMsg['data'] = ['status' => EventRound::find($eventId)?->status];
        } catch (\Throwable $th) {
            $returnMsg = helpersFailMessage($th->getMessage());
        }

        return $returnMsg;
    }

    /**
     * 종료 예약 시각이 지났으면 종료(X)로 전환한다. (Job·스케줄러 공용, 여러 번 불려도 한 번만 처리)
     *
     * @return bool 이번 호출로 종료했으면 true
     */
    public function closeIfDue(int $eventId): bool
    {
        $event = EventRound::find($eventId);

        if ($event === null || ! $event->isClosing() || $event->closing_at->isFuture()) {
            return false;
        }

        return ($this->closeVoting($eventId, 'auto', $event->closing_at->timestamp)['isSuccess'] ?? false) === true;
    }

    /**
     * 투표 마감: 행사 상태를 '종료(X)'로 전환한다.
     * (수동 마감 버튼 및 자동 종료 스케줄러에서 공통으로 사용)
     *
     * @return array{isSuccess:bool, message?:string}
     */
    public function closeVoting(int $eventId, string $trigger = 'manual', ?int $expectedClosingAt = null): array
    {
        $returnMsg = $this->returnMsg;

        try {
            // 행사 행을 잠근 채 상태를 확인·전환한다.
            // 수동 마감과 자동 마감(9시)이 겹쳐도 한 번만 처리되어 브로드캐스트·리포트가 중복되지 않는다.
            $event = DB::transaction(function () use ($eventId, $trigger, $expectedClosingAt): EventRound {
                /** @var EventRound|null $locked */
                $locked = EventRound::lockForUpdate()->find($eventId);
                if ($locked === null) {
                    throw new Exception('행사를 찾을 수 없습니다.');
                }

                if ($locked->status === EventRound::STATUS_CLOSED) {
                    throw new Exception('이미 종료된 행사입니다.');
                }

                if ($locked->isOneToOne() || $expectedClosingAt !== null) {
                    $this->ensureSameClosing($locked, $expectedClosingAt);
                    if ($trigger === 'auto' && $locked->closing_at->isFuture()) {
                        throw new Exception('아직 결과 발표 시각이 되지 않았습니다.');
                    }
                } elseif ($locked->status !== EventRound::STATUS_VOTING) {
                    throw new Exception('매칭 중인 행사만 종료할 수 있습니다.');
                }

                $locked->status     = EventRound::STATUS_CLOSED;
                $locked->closed_at  = now();
                $locked->closing_at = null; // 종료 예약은 소진됐으므로 비운다. (실제 종료 시각은 closed_at)
                $locked->save();

                return $locked;
            });

            // 참가자 화면을 실시간으로 갱신하여 매칭 결과를 바로 노출. 와인파티·1:1 공통.
            broadcast(new EventClosed($event->id));

            // 운영진 텔레그램 요약 리포트는 비동기(Job)로 전송한다. (마감 응답을 지연시키지 않음)
            SendCloseVotingReportJob::dispatch($event->id, $trigger);

            $returnMsg         = helpersSuccessMessage('매칭을 마감했습니다.');
            $returnMsg['data'] = ['status' => EventRound::STATUS_CLOSED];
        } catch (\Throwable $th) {
            $returnMsg = helpersFailMessage($th->getMessage());
        }

        return $returnMsg;
    }

    /**
     * 종료(X) 되돌리기 — 종료된 행사를 "종료 직전 상태"로 강제 복구한다.
     *
     * 실수로 매칭을 종료했을 때, DB의 status 를 직전 운영 상태로 되돌려 다시 진행/매칭을 이어가게 한다.
     * 행사 타입별로 종료 직전 상태가 다르므로 그에 맞춰 복구한다:
     *  - 와인파티(wine): 매칭중(V) 에서 종료되므로 X → V 로 되돌린다. (매칭 선택 재개)
     *  - 1:1(one):      진행(S) 에서 바로 종료되므로 X → S 로 되돌린다. (별도 V 단계 없음)
     *
     * current_round(턴)·좌석은 종료로 바뀌지 않으므로 건드리지 않는다.
     * voting_opened_at 도 유지한다. (자동 9시 마감 기준점. 되돌린 뒤 와인파티는 다시 그 기준이 적용됨)
     *
     * @return array{isSuccess:bool, msg?:string, data?:array{status:string}}
     */
    public function reopenFromClosed(int $eventId): array
    {
        $returnMsg = $this->returnMsg;

        try {
            $result = DB::transaction(function () use ($eventId): string {
                /** @var EventRound $event */
                $event = EventRound::lockForUpdate()->find($eventId);
                if ($event === null) {
                    throw new Exception('행사를 찾을 수 없습니다.');
                }

                if ($event->status !== EventRound::STATUS_CLOSED) {
                    throw new Exception('이미 종료되지 않은 행사입니다. 되돌릴 수 없습니다.');
                }

                // 타입별로 "종료 직전" 상태로 복구한다.
                //  - 1:1(one): 진행(S) 에서 바로 종료되므로 S 로.
                //  - 와인파티(wine): 매칭중(V) 에서 종료되므로 V 로.
                $target = $event->isOneToOne()
                    ? EventRound::STATUS_STARTED
                    : EventRound::STATUS_VOTING;

                $event->status    = $target;
                $event->closed_at = null; // 종료를 되돌렸으므로 종료 시각도 비운다. (다시 종료하면 새로 기록)

                // 되돌리는 시점에 매칭 선택 기준점이 비어 있으면 지금으로 채운다.
                // (정상 흐름이라면 진행/매칭 시작 때 이미 기록돼 있어 유지된다.)
                if ($event->voting_opened_at === null) {
                    $event->voting_opened_at = now();
                }

                $event->save();

                return $target;
            });

            // 참가자 화면 실시간 복구:
            //  - V(와인파티): '매칭하기' 탭을 다시 열어야 하므로 EventVotingOpened.
            //  - S(1:1):      홈/매칭 선택을 다시 노출해야 하므로 RotationUpdated.
            if ($result === EventRound::STATUS_VOTING) {
                broadcast(new \App\Events\EventVotingOpened($eventId));
            } else {
                broadcast(new \App\Events\RotationUpdated($eventId));
            }

            $label             = EventRound::statusOptions()[$result] ?? $result;
            $returnMsg         = helpersSuccessMessage("종료를 되돌렸습니다. (현재 상태: {$label})");
            $returnMsg['data'] = ['status' => $result];
        } catch (\Throwable $th) {
            $returnMsg = helpersFailMessage($th->getMessage());
        }

        return $returnMsg;
    }

    /**
     * 투표 참여 현황: 성별별로 "1표 이상 던진 회원 수 / 전체 회원 수".
     * 매칭중(V)·1:1 진행(S) 동안 관리자가 마감 전에 참여율을 확인하는 용도.
     *
     * @return array{
     *     voted: int, total: int,
     *     male: array{voted:int, total:int},
     *     female: array{voted:int, total:int}
     * }
     */
    public function voteProgress(int $eventId): array
    {
        $totals = Member::query()
            ->where('event_id', $eventId)
            ->selectRaw('gender, count(*) as cnt')
            ->groupBy('gender')
            ->pluck('cnt', 'gender');

        // 소프트 삭제된 회원의 표는 집계하지 않는다.
        $voted = Vote::query()
            ->join('members', 'members.id', '=', 'event_votes.voter_id')
            ->where('event_votes.event_id', $eventId)
            ->whereNull('members.deleted_at')
            ->selectRaw('members.gender as gender, count(distinct event_votes.voter_id) as cnt')
            ->groupBy('members.gender')
            ->pluck('cnt', 'gender');

        $male   = ['voted' => (int) ($voted[Member::GENDER_MALE] ?? 0), 'total' => (int) ($totals[Member::GENDER_MALE] ?? 0)];
        $female = ['voted' => (int) ($voted[Member::GENDER_FEMALE] ?? 0), 'total' => (int) ($totals[Member::GENDER_FEMALE] ?? 0)];

        return [
            'voted'  => $male['voted'] + $female['voted'],
            'total'  => $male['total'] + $female['total'],
            'male'   => $male,
            'female' => $female,
        ];
    }

    /**
     * 투표(매칭) 종료 시 운영진 텔레그램으로 요약 리포트를 보낸다.
     * SendCloseVotingReportJob(비동기 큐)에서 호출된다.
     * 전송 자체가 실패하더라도 예외를 삼켜 Job 이 과도하게 재시도하지 않도록 한다.
     *
     * @param  int     $eventId  종료된 행사 id
     * @param  string  $trigger  마감 트리거: 'manual'(수동) | 'auto'(자동 9시 마감)
     */
    public function sendCloseVotingReport(int $eventId, string $trigger): void
    {
        try {
            // 운영(production) 환경에서만 보낸다. 로컬/스테이징에서는 실제 운영진 채팅방으로 나가지 않게 한다.
            if (! app()->isProduction()) {
                return;
            }

            $notifier = TelegramNotifier::fromConfig();
            if (! $notifier->isConfigured()) {
                return; // 미설정이면 조립 비용 없이 건너뛴다.
            }

            $event = EventRound::find($eventId);
            if ($event === null) {
                return; // 큐 처리 시점에 행사가 사라졌으면 조용히 종료.
            }

            $notifier->send($this->buildCloseVotingReport($event, $trigger));
        } catch (\Throwable $th) {
            channelLog(message: $th, channel: 'telegram', level: 'error');
        }
    }

    /**
     * 종료 요약 리포트 본문(텔레그램 HTML)을 조립한다.
     *
     * 포함 정보: 행사명/타입/일시, 마감 방식(수동/자동), 참가 수(남/여/합계),
     * 노쇼 수(남/여/합계), 투표 참여자 수, 상호 매칭 쌍 수, 메시지/요청 건수.
     *
     * @param  string  $trigger  'manual' | 'auto'
     */
    private function buildCloseVotingReport(EventRound $event, string $trigger): string
    {
        $maleCount   = $event->members()->where('gender', Member::GENDER_MALE)->count();
        $femaleCount = $event->members()->where('gender', Member::GENDER_FEMALE)->count();
        $totalCount  = $maleCount + $femaleCount;

        // 투표를 1표라도 한 고유 참가자 수(성별별). voter_id 를 members 와 조인해 집계한다.
        $voterCount = Vote::query()
            ->where('event_id', $event->id)
            ->distinct('voter_id')
            ->count('voter_id');

        $maleVoterCount = Vote::query()
            ->where('event_votes.event_id', $event->id)
            ->join('members', 'members.id', '=', 'event_votes.voter_id')
            ->where('members.gender', Member::GENDER_MALE)
            ->distinct('event_votes.voter_id')
            ->count('event_votes.voter_id');

        $femaleVoterCount = Vote::query()
            ->where('event_votes.event_id', $event->id)
            ->join('members', 'members.id', '=', 'event_votes.voter_id')
            ->where('members.gender', Member::GENDER_FEMALE)
            ->distinct('event_votes.voter_id')
            ->count('event_votes.voter_id');

        // 전체 상호 매칭 수(쌍). 남자 기준으로 묶은 목록의 길이는 "매칭된 사람 수"라 쓰지 않는다.
        $pairCount = $this->matchService->mutualPairCount($event->id);

        // 노쇼: 체크인 명단(event_rosters)에 있었으나 당일 참석(체크인)하지 않은 신청자 수.
        // checked_in_at 이 null 이면 미참석(노쇼)으로 본다. 성별이 F 가 아니면 남(M)으로 귀속한다.
        $noShowBase   = $event->rosters()->whereNull('checked_in_at');
        $noShowTotal  = (clone $noShowBase)->count();
        $noShowFemale = (clone $noShowBase)->where('gender', Member::GENDER_FEMALE)->count();
        $noShowMale   = $noShowTotal - $noShowFemale;

        $messageCount = $event->messages()->count();
        $requestCount = $event->adminRequests()->count();

        $typeLabel    = EventRound::typeOptions()[$event->type] ?? $event->type;
        $triggerLabel = $trigger === 'auto' ? '자동 마감 (오전 9시)' : '수동 마감';
        $timeLabel    = $event->event_time
            ? $event->event_time->format('Y-m-d H:i')
            : '(미지정)';

        $title = e($event->title);

        return implode("\n", [
            '🏁 <b>매칭 종료 알림</b>',
            '',
            "🍷 <b>행사명</b> : {$title}",
            "📋 <b>행사종류</b> : {$typeLabel}",
            "🗓 <b>행사일시</b> : {$timeLabel}",
            "⏱ <b>마감종류</b> : {$triggerLabel}",
            '',
            '👥 <b>참가</b> : 총 ' . number_format($totalCount) . '명 (남 ' . number_format($maleCount) . ' / 여 ' . number_format($femaleCount) . ')',
            '🚫 <b>노쇼</b> : 총 ' . number_format($noShowTotal) . '명 (남 ' . number_format($noShowMale) . ' / 여 ' . number_format($noShowFemale) . ')',
            '🗳 <b>투표 참여</b> : ' . number_format($voterCount) . '명 (남 ' . number_format($maleVoterCount) . ' / 여 ' . number_format($femaleVoterCount) . ')',
            '❤️ <b>상호 매칭</b> : ' . number_format($pairCount) . '쌍',
            '',
            '💬 메시지 ' . number_format($messageCount) . '건 · 📨 요청 ' . number_format($requestCount) . '건',
        ]);
    }

}
