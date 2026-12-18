<?php

namespace App\Http\Controllers\Rotation;

use App\Http\Requests\Admin\Rotation\IdsRequest;
use App\Http\Requests\Admin\Rotation\RosterAddRequest;
use App\Http\Requests\Admin\Rotation\RosterCheckInRequest;
use App\Http\Requests\Admin\Rotation\RosterDevSeedRostersRequest;
use App\Http\Requests\Admin\Rotation\RosterLeaveRequest;
use App\Http\Requests\Admin\Rotation\RosterSetTicketRequest;
use App\Http\Requests\Admin\Rotation\RosterUpdateRequest;
use App\Exceptions\PaymentRuleException;
use App\Models\EventPayback;
use App\Models\EventRoster;
use App\Models\EventRound;
use App\Models\Member;
use App\Models\RotationTable;
use App\Services\Rotation\EventContextService;
use App\Services\Rotation\MemberLabelService;
use App\Services\Rotation\PaybackService;
use App\Services\Rotation\RevenueService;
use App\Services\Rotation\RosterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * 체크인 — event_rosters (닉네임·플랫폼·성별 명단, 현장 체크인·번호표·테이블 지정).
 */
class RosterController extends RotationBaseController
{
    private const DUMMY_FORBIDDEN = '운영 환경이 아닌 곳에서 최고관리자만 사용할 수 있습니다.';

    public function __construct(
        Request $request,
        protected RosterService $rosterService,
        protected EventContextService $eventContextService,
        protected MemberLabelService $memberLabelService,
        protected RevenueService $revenueService,
        protected PaybackService $paybackService,
    ) {
        parent::__construct($request);
    }

    /**
     * 사이드바 "체크인" 진입점. 지금 운영할 행사(진행 중 > 가까운 예정 > 최근)의 체크인 화면으로 보낸다.
     * 행사가 하나도 없으면 행사 생성 화면으로 보낸다. (행사는 체크인 화면 상단 탭바에서 바꿀 수 있다.)
     */
    public function checkinCurrent(): RedirectResponse
    {
        $eventId = $this->eventContextService->currentEventId();

        if ($eventId === null) {
            return redirect()->route('admin.rotation.event.create');
        }

        return redirect()->route('admin.rotation.event.checkin', ['id' => $eventId]);
    }

    /**
     * 체크인 전용 화면 (현장용).
     */
    public function checkinIndex(int $id): View
    {
        $event = EventRound::find($id);
        abort_if($event === null, 404);

        // 1:1 소개팅(음료 선택 켜짐)은 체크인 화면에서 음료 선택지/선택 현황도 다룬다. (음료별 선택 인원수 포함)
        $memberTableNos = [];
        if ($event->usesDrinks()) {
            $event->load([
                'drinks'  => fn ($q) => $q->withCount('members'),
                'members' => fn ($q) => $q->select(['id', 'event_id', 'name', 'gender', 'event_drink_id', 'drink_served_at']),
            ]);
            $memberTableNos = $this->memberTableNosFor($event);
        }

        return view('admin.rotation.checkin', [
            'event'           => $event,
            // 1:1 음료 현황 표기용 — 회원 id => 기준(입장등록 때 배정된) 테이블 번호
            'memberTableNos'  => $memberTableNos,
            'platformOptions' => Member::platformOptions(),
            'payTypeOptions'  => EventRoster::payTypeOptions(),
            'rateOptions'     => EventPayback::rateOptions(),
            'bankOptions'     => EventPayback::bankOptions(),
            // 체크인 때 테이블 지정용 — 이 행사의 테이블 목록 (번호 오름차순)
            'tables'          => RotationTable::where('event_id', $id)->orderBy('table_no')->get(['id', 'table_no']),
            // 최고관리자 전용 도구(기존 테이블 동기화 등) 노출 여부
            'devMode'         => $this->isSuperAdmin(),
            // 더미 데이터 버튼(명단 추가/체크인/입장등록)은 최고관리자 + 운영(production)이 아닐 때만 노출
            'dummyMode'       => $this->canUseDummyTools(),
        ]);
    }

    /**
     * 회원별 기준(홈) 테이블 번호 맵(회원 id => 테이블 번호). 입장등록 때 배정된 자리이며 로테이션으로 바뀌지 않는다.
     * 기준 좌석이 없으면 키가 없다.
     *
     * @return array<int, int>
     */
    private function memberTableNosFor(EventRound $event): array
    {
        $out = [];
        foreach ($event->rotationSeats()->registered()->with('table:id,table_no')->get() as $seat) {
            $home = $seat->table?->table_no;
            if ($home !== null && $seat->member_id !== null) {
                $out[$seat->member_id] = (int) $home;
            }
        }

        return $out;
    }

    /**
     * 체크인 명단 목록 (ajax) + 테이블별 성비.
     */
    public function rosterList(int $id): JsonResponse
    {
        // 번호표로 입장등록한 회원 현황 ("성별|번호" => 등록 시각)
        $registered = $this->rosterService->registeredTickets($id);
        // 입장등록 완료자의 회원 상세 모달용 데이터 ("성별|번호" => 회원 배열)
        $memberDetails = $this->memberDetailsByTicket($id);
        // 종료(X)된 행사에서 끝까지 체크인하지 않은 사람은 노쇼로 표시한다.
        $isClosed = EventRound::whereKey($id)->value('status') === EventRound::STATUS_CLOSED;

        // 페이백 정보(비율·금액·입금 상태)를 카드에 함께 보여주려고 한 번에 불러온다.
        // 테이블은 기준 좌석(seat)에만 저장하므로 함께 불러온다.
        $rosterModels = $this->rosterService->rosterList($id)->load(['payback', 'seat:id,event_roster_id,rotation_table_id']);
        // 이탈 처리된 사람은 번호표가 비어 있으므로 보관해 둔 회원 id 로 상세 데이터를 붙인다.
        $leftDetails  = $this->memberDetailsById($id, $rosterModels->pluck('left_member_id')->filter()->map(fn ($v) => (int) $v)->values()->all());

        $rosters = $rosterModels->map(function (EventRoster $r) use ($registered, $memberDetails, $leftDetails, $isClosed): array {
            $regKey = $r->ticket_no !== null ? ($r->gender . '|' . (int) $r->ticket_no) : null;

            return [
                'member'            => $regKey !== null
                    ? ($memberDetails[$regKey] ?? null)
                    : ($r->left_member_id !== null ? ($leftDetails[(int) $r->left_member_id] ?? null) : null),
                'id'                => $r->id,
                'name'              => $r->name,
                'gender'            => $r->gender,
                'platform'          => $r->platform,
                'pay_type'          => $r->pay_type ?: EventRoster::PAY_NORMAL,
                'paid_amount'       => $r->paid_amount, // 계좌이체(T) 결제 금액
                // 페이백 대상이면 비율·금액·입금 완료 여부 + 계좌 (프로필 팝업에서 함께 고치기 위해)
                'payback'           => $r->payback !== null ? [
                    'rate'           => $r->payback->payback_rate,
                    'amount'         => $r->payback->payback_amount,
                    'done'           => $r->payback->isTransferred(),
                    'bank_name'      => $r->payback->bank_name,
                    'account_number' => $r->payback->account_number,
                    'account_holder' => $r->payback->account_holder,
                ] : null,
                'height'            => $r->height,
                'birth_year'        => $r->birth_year,
                'job'               => $r->job,
                'merit'             => $r->merit,
                'ticket_no'         => $r->ticket_no,
                'rotation_table_id' => $r->homeTableId(),
                'left_member_id'    => $r->left_member_id,
                // 이탈 처리 기록이 있어 원복할 수 있는지
                'can_restore'       => $r->checked_in_at !== null && $r->ticket_no === null && is_array($r->left_snapshot),
                'checked_in'        => $r->checked_in_at !== null,
                'is_no_show'        => $isClosed && $r->checked_in_at === null,
                // 이탈(환불) 처리 여부 — 판정은 EventRoster::isLeft() 한 곳에서만 한다.
                'is_left'           => $r->isLeft(),
                'checked_in_at'     => $r->checked_in_at?->format('Y-m-d H:i'),
                // 입장등록 여부: 이 번호표(같은 성별)로 가입한 회원이 있는지
                'registered'        => $regKey !== null && isset($registered[$regKey]),
                'registered_at'     => $regKey !== null ? ($registered[$regKey] ?? null) : null,
            ];
        })->all();

        return response()->json([
            'data'         => $rosters,
            'total'        => count($rosters),
            'averages'     => EventRound::participantAverages($rosterModels),
            // 테이블별 성비 요약 — 체크인 명단(roster) 기준이라 입장등록 전에도 즉시 반영된다.
            'table_ratios' => $this->rosterService->tableGenderRatios($id),
        ]);
    }

    /**
     * 행사 회원의 상세 모달용 데이터. 키는 "성별|번호표". (숫자 번호표가 아닌 회원은 명단과 연결되지 않으므로 제외)
     * 행사 상세의 상세보기 버튼과 같은 형태(label·age, 최고관리자는 password 포함)로 만든다.
     *
     * @return array<string, array<string, mixed>>
     */
    private function memberDetailsByTicket(int $eventId): array
    {
        $labelMap   = $this->memberLabelService->labelMap($eventId);
        $superAdmin = $this->isSuperAdmin();
        $out        = [];

        Member::where('event_id', $eventId)->get()->each(function (Member $m) use (&$out, $labelMap, $superAdmin): void {
            if (! ctype_digit((string) $m->name)) {
                return;
            }

            $out[$m->gender . '|' . (int) $m->name] = $this->memberDetailData($m, $labelMap, $superAdmin);
        });

        return $out;
    }

    /**
     * 이탈 처리된 명단의 회원 상세 모달용 데이터. 키는 회원 id.
     * (이탈하면 번호표 연결이 끊기므로 명단에 보관한 left_member_id 로 찾는다.)
     *
     * @param  list<int>  $memberIds
     * @return array<int, array<string, mixed>>
     */
    private function memberDetailsById(int $eventId, array $memberIds): array
    {
        if ($memberIds === []) {
            return [];
        }

        $labelMap   = $this->memberLabelService->labelMap($eventId);
        $superAdmin = $this->isSuperAdmin();
        $out        = [];

        Member::where('event_id', $eventId)->whereIn('id', $memberIds)->get()->each(function (Member $m) use (&$out, $labelMap, $superAdmin): void {
            $out[$m->id] = $this->memberDetailData($m, $labelMap, $superAdmin);
        });

        return $out;
    }

    /**
     * 회원 1명의 상세 모달용 배열 (label·age, 최고관리자는 password 포함).
     *
     * @param  array<string, mixed>  $labelMap
     * @return array<string, mixed>
     */
    private function memberDetailData(Member $m, array $labelMap, bool $superAdmin): array
    {
        $data = $m->toArray();
        if ($superAdmin) {
            $data['password'] = $m->password;
        }
        $data['age']           = $m->birth_year ? (now()->year - $m->birth_year + 1) : null;
        $data['last_login_at']      = $m->last_login_at?->format('Y-m-d H:i');
        $data['last_active_at']     = $m->last_active_at?->format('Y-m-d H:i');
        $data['result_reviewed_at'] = $m->result_reviewed_at?->format('Y-m-d H:i');
        $data['label']              = $this->memberLabelService->label($labelMap, $m->gender, $m->name, $m->platform);

        return $data;
    }

    /**
     * 체크인 명단 1명 추가 (닉네임/플랫폼/성별 + 결제 유형 · 페이백).
     * 명단 추가와 페이백 설정은 한 트랜잭션이라, 페이백 조건이 맞지 않으면 명단도 추가되지 않는다.
     */
    public function rosterAdd(RosterAddRequest $request, int $id): JsonResponse
    {
        try {
            $result = DB::transaction(function () use ($request, $id): array {
                $added = $this->rosterService->rosterAdd(
                    $id,
                    (string) $request->validated('name'),
                    $request->validated('platform'),
                    $request->validated('gender'),
                    $request->safe()->only(['height', 'birth_year', 'job', 'merit']),
                    $request->validated('pay_type'),
                );
                if (($added['isSuccess'] ?? false) !== true || ! $request->hasPaymentDetails()) {
                    return $added;
                }

                $payment = $this->paybackService->applyRosterPayment($id, (int) $added['roster_id'], $request->paymentInput());
                if (($payment['isSuccess'] ?? false) !== true) {
                    // 예외로 트랜잭션을 롤백해 방금 추가한 명단도 되돌린다.
                    throw new PaymentRuleException($payment['msg'] ?? '페이백을 저장하지 못했습니다.');
                }

                return $added;
            });
        } catch (PaymentRuleException $e) {
            return $this->respond(helpersFailMessage($e->getMessage()));
        }

        return $this->respond($result, Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    /**
     * 체크인 명단 1건 수정 (프로필 + 결제 유형 · 페이백). 모두 한 트랜잭션에서 저장한다.
     */
    public function rosterUpdate(RosterUpdateRequest $request, int $id, int $rosterId): JsonResponse
    {
        // 주소의 행사(id)에 속한 명단만 고칠 수 있다.
        if (! EventRoster::where('event_id', $id)->whereKey($rosterId)->exists()) {
            return $this->respond(helpersFailMessage('이 행사의 명단에서 찾을 수 없습니다.'), Response::HTTP_NOT_FOUND);
        }

        $payment = $request->paymentInput();
        $profile = array_diff_key($request->validated(), array_flip(['pay_type', 'paid_amount', 'payback_rate', 'bank_name', 'account_number', 'account_holder']));

        try {
            $result = DB::transaction(function () use ($id, $rosterId, $payment, $profile): array {
                // 결제 유형·페이백은 공통 규칙(무료↔페이백, 입금 완료 잠금)으로 먼저 처리한다.
                if ($payment !== []) {
                    $res = $this->paybackService->applyRosterPayment($id, $rosterId, $payment);
                    if (($res['isSuccess'] ?? false) !== true) {
                        throw new PaymentRuleException($res['msg'] ?? '저장하지 못했습니다.');
                    }
                }
                $before = EventRoster::whereKey($rosterId)->first(['platform', 'gender']);
                $res    = $this->rosterService->rosterUpdate($rosterId, $profile);
                if (($res['isSuccess'] ?? false) !== true) {
                    throw new PaymentRuleException($res['msg'] ?? '저장하지 못했습니다.');
                }

                // 플랫폼·성별이 바뀌면 참가비가 달라지므로 페이백 금액도 맞춘다. (입금 완료면 거부 → 전체 롤백)
                $reprice = $this->paybackService->repriceForProfileChange($id, $rosterId, $before?->platform, $before?->gender);
                if (($reprice['isSuccess'] ?? false) !== true) {
                    throw new PaymentRuleException($reprice['msg'] ?? '저장하지 못했습니다.');
                }

                return $res;
            });
        } catch (PaymentRuleException $e) {
            return $this->respond(helpersFailMessage($e->getMessage()));
        }

        return $this->respond($result, Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    /**
     * 체크인 명단 삭제 (ids 배열). 체크인한 사람은 서비스에서 거부한다.
     */
    public function rosterDelete(IdsRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->rosterService->rosterDelete($request->validated('ids')), Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    /**
     * 체크인(참석/노쇼) 토글 + 번호표 부여.
     * ticket_no 를 보내면 그 번호(1순위·수동), 비우면 그 성별의 가장 작은 빈 번호(2순위·자동).
     */
    public function rosterToggleCheckIn(RosterCheckInRequest $request, int $id, int $rosterId): JsonResponse
    {
        return $this->respond($this->rosterService->rosterToggleCheckIn(
            $rosterId,
            $request->nullableInt('ticket_no'),
            $request->nullableInt('rotation_table_id'),
        ));
    }

    /**
     * 참석자 이탈(환불) 처리. 환불 비율을 주면 페이백 입금 완료까지 함께 처리하고, 좌석·번호표를 비운다.
     */
    public function rosterLeave(RosterLeaveRequest $request, int $id, int $rosterId): JsonResponse
    {
        return $this->respond($this->rosterService->rosterLeave(
            $id,
            $rosterId,
            $request->nullableInt('refund_rate'),
            auth('admin')->id(),
        ));
    }

    /**
     * 이탈(환불) 처리 원복. 환불 입금 완료 취소 + 번호표·테이블·좌석 복구.
     */
    public function rosterRestore(int $id, int $rosterId): JsonResponse
    {
        return $this->respond($this->rosterService->rosterRestore($id, $rosterId));
    }

    /**
     * 번호표 변경 (관리자). 이미 입장등록한 회원의 번호표도 함께 바뀐다.
     * rotation_table_id 를 보내면 앉을 테이블도 함께 바꾼다.
     */
    public function rosterSetTicket(RosterSetTicketRequest $request, int $id, int $rosterId): JsonResponse
    {
        return $this->respond($this->rosterService->rosterSetTicket(
            $rosterId,
            (int) $request->validated('ticket_no'),
            $request->nullableInt('rotation_table_id'),
        ));
    }

    /**
     * [개발용] 체크인(참석)된 사람들 기준으로 입장등록(회원) 더미 데이터 생성. (최고관리자 · 운영 환경 제외)
     */
    public function rosterDevSeed(int $id): JsonResponse
    {
        if (! $this->canUseDummyTools()) {
            return $this->forbidden(self::DUMMY_FORBIDDEN);
        }

        return $this->respond($this->rosterService->devSeedRegistrations($id));
    }

    /**
     * [개발용] 체크인 명단에 더미 신청자를 추가한다. (최고관리자 · 운영 환경 제외)
     */
    public function rosterDevSeedRosters(RosterDevSeedRostersRequest $request, int $id): JsonResponse
    {
        if (! $this->canUseDummyTools()) {
            return $this->forbidden(self::DUMMY_FORBIDDEN);
        }

        return $this->respond($this->rosterService->devSeedRosters(
            $id,
            (int) $request->validated('male'),
            (int) $request->validated('female'),
        ));
    }

    /**
     * [개발용] 미도착 명단 전체를 체크인한다. (번호표·테이블 자동, 최고관리자 · 운영 환경 제외)
     */
    public function rosterDevCheckIn(int $id): JsonResponse
    {
        if (! $this->canUseDummyTools()) {
            return $this->forbidden(self::DUMMY_FORBIDDEN);
        }

        return $this->respond($this->rosterService->devCheckInAll($id));
    }
}
