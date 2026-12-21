<?php

namespace App\Http\Controllers\Rotation;

use App\Http\Requests\Admin\RotationSeatingStoreRequest;
use App\Http\Requests\Admin\Rotation\SeatingCloseVotingRequest;
use App\Http\Requests\Admin\Rotation\SeatingDeleteRequest;
use App\Http\Requests\Admin\Rotation\SeatingAutoArrangeRequest;
use App\Http\Requests\Admin\Rotation\SeatingTableAddRequest;
use App\Http\Requests\Admin\Rotation\SeatingTableDeleteRequest;
use App\Http\Requests\Admin\Rotation\SeatingEventRequest;
use App\Http\Requests\Admin\Rotation\SeatingRotationLimitRequest;
use App\Models\EventRound;
use App\Services\Rotation\EventContextService;
use App\Services\Rotation\SeatingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * 로테이션 진행 — 기준자리 배정 + 턴 진행/되돌리기 + 매칭 시작·종료 등 행사 상태 전이.
 * (규칙·상태 전이는 SeatingService, 마지막 턴 계산은 EventRound::maxRound())
 */
class SeatingController extends RotationBaseController
{
    public function __construct(
        Request $request,
        protected SeatingService $seatingService,
        protected EventContextService $eventContextService,
    ) {
        parent::__construct($request);
    }

    public function seatingIndex(): View
    {
        $events  = EventRound::orderByDesc('id')->get();
        // 행사 미지정 시: 진행 중 > 가까운 예정 > 최근 행사 (사이드바 "체크인"과 같은 기준)
        $eventId = (int) ($this->request->input('eventId')
            ?: ($this->eventContextService->currentEventId() ?? ($events->first()->id ?? 0)));

        return view('admin.rotation.seating', [
            'events'       => $events,
            'eventId'      => $eventId,
            // 회원 상세 모달(_memberDetailModal)용 — 음료 선택지 포함
            'currentEvent' => $events->isEmpty() ? null : EventRound::with('drinks')->find($eventId),
            'isSuperAdmin' => $this->isSuperAdmin(),
            'roundNo'      => (int) ($this->request->input('roundNo') ?? 0),
            'statuses'     => EventRound::statusOptions(),
        ]);
    }

    /**
     * 특정 행사·턴의 회원 목록과 좌석 현황을 한 번에 반환.
     */
    public function seatingData(): JsonResponse
    {
        [$eventId, $roundNo] = $this->boardQuery();

        if ($this->request->boolean('stateOnly')) {
            return response()->json($this->seatingService->seatingState(EventRound::find($eventId)));
        }

        // 결과 발표 예약 시각이 지났는데 아직 종료되지 않았으면 여기서 바로 종료한다.
        // (큐가 sync 이거나 스케줄러가 안 돌아도 화면이 "0초"에 멈추지 않게)
        $this->seatingService->closeIfDue($eventId);

        return response()->json([
            'members' => $this->seatingService->seatingMembers($eventId),
            'board'   => $this->seatingService->seatingBoard($eventId, $roundNo),
        ]);
    }

    /**
     * 특정 행사·턴의 좌석 현황(테이블 그리드).
     */
    public function seatingBoard(): JsonResponse
    {
        [$eventId, $roundNo] = $this->boardQuery();

        return response()->json($this->seatingService->seatingBoard($eventId, $roundNo));
    }

    /**
     * 투표 참여 현황(성별별 투표 완료 수 / 전체 수). 매칭 진행 중 관리자 화면이 주기적으로 조회한다.
     */
    public function seatingVoteProgress(): JsonResponse
    {
        return response()->json($this->seatingService->voteProgress((int) $this->request->input('eventId')));
    }

    /**
     * 행사의 좌석 배정 대상 회원 목록 (성별 포함).
     */
    public function seatingMembers(): JsonResponse
    {
        return response()->json($this->seatingService->seatingMembers((int) $this->request->input('eventId')));
    }

    /**
     * 기준자리 배정. 넣을 때마다 호출.
     */
    public function seatingStore(RotationSeatingStoreRequest $request): JsonResponse
    {
        return $this->respond($this->seatingService->seatingUpsert((object) $request->validated()), Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    /**
     * 기준자리 제거.
     */
    public function seatingDelete(SeatingDeleteRequest $request): JsonResponse
    {
        return $this->respond($this->seatingService->seatingDelete((int) $request->validated('id')), Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    /**
     * 로테이션 횟수(총 턴 수) 지정. 비우면 테이블 수만큼. (0턴에서만 가능 — 서비스에서 검증)
     */
    public function seatingRotationLimit(SeatingRotationLimitRequest $request): JsonResponse
    {
        return $this->respond($this->seatingService->setRotationLimit(
            (int) $request->validated('event_id'),
            $request->nullableInt('rotation_limit'),
        ));
    }

    /**
     * 테이블 추가 (마지막 번호 뒤로 count 개). 진행 중이어도 남자들의 현재 자리가 유지되도록 홈 테이블을 다시 계산한다.
     */
    public function seatingTableAdd(SeatingTableAddRequest $request): JsonResponse
    {
        return $this->respond($this->seatingService->tableAdd(
            (int) $request->validated('event_id'),
            (int) ($request->validated('count') ?? 1),
            $request->nullableInt('table_no'),
        ));
    }

    /**
     * 테이블 1개 삭제. 로테이션 진행 중이어도 남자들의 현재 자리가 유지되도록 홈 테이블을 다시 계산한다.
     */
    public function seatingTableDelete(SeatingTableDeleteRequest $request): JsonResponse
    {
        return $this->respond($this->seatingService->tableDelete(
            (int) $request->validated('event_id'),
            (int) $request->validated('table_id'),
        ));
    }

    /**
     * 0턴 테이블 최적화: 성별마다 기준(홈) 테이블을 고르게 재배정해 빈 테이블을 떨어뜨린다. apply=1 이면 저장, 아니면 미리보기.
     */
    public function seatingAutoArrange(SeatingAutoArrangeRequest $request): JsonResponse
    {
        return $this->respond($this->seatingService->autoArrange(
            (int) $request->validated('event_id'),
            $request->boolean('apply'),
        ));
    }

    /**
     * 로테이션 진행: 현재 턴 +1. (여자 고정 / 남자 한 칸 이동)
     */
    public function seatingRotate(SeatingEventRequest $request): JsonResponse
    {
        return $this->respond($this->seatingService->rotateProgress(
            $this->eventId($request),
            $request->nullableInt('expected_round'),
        ), Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    /**
     * 로테이션 되돌리기: 현재 턴 -1. (실수로 한 번 더 진행했을 때)
     */
    public function seatingRotateBack(SeatingEventRequest $request): JsonResponse
    {
        return $this->respond($this->seatingService->rotateBack($this->eventId($request)), Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    /**
     * 시작 전으로 되돌리기: 현재 턴을 바로 0턴(대기)으로. (좌석·메시지·투표는 그대로 둔다)
     */
    public function seatingRotateReset(SeatingEventRequest $request): JsonResponse
    {
        return $this->respond($this->seatingService->rotateBack($this->eventId($request), true), Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    /**
     * 매칭(투표) 시작: 진행(S) → 매칭중(V). (와인파티)
     */
    public function seatingFinish(SeatingEventRequest $request): JsonResponse
    {
        return $this->respond($this->seatingService->openVoting($this->eventId($request)), Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    /**
     * 확인창에서 선택한 예약 또는 즉시 발표 동작만 요청한다.
     */
    public function seatingCloseVoting(SeatingCloseVotingRequest $request): JsonResponse
    {
        return $this->respond($this->seatingService->endMatching(
            $this->eventId($request),
            $request->validated('action'),
            $request->nullableInt('minutes'),
            $request->nullableInt('expected_closing_at'),
        ), Response::HTTP_CONFLICT);
    }

    /**
     * 화면에서 확인한 매칭 종료 예약만 취소한다.
     */
    public function seatingCancelClosing(SeatingEventRequest $request): JsonResponse
    {
        return $this->respond($this->seatingService->cancelClosing(
            $this->eventId($request),
            $request->nullableInt('expected_closing_at'),
        ), Response::HTTP_CONFLICT);
    }

    /**
     * 종료 되돌리기: 종료(X) → 직전 상태. (와인파티 → 매칭중 V, 1:1 → 진행 S)
     */
    public function seatingReopen(SeatingEventRequest $request): JsonResponse
    {
        return $this->respond($this->seatingService->reopenFromClosed($this->eventId($request)));
    }

    /**
     * 매칭 시작 취소: 매칭중(V) → 진행(S). (와인파티 전용)
     */
    public function seatingCancelVoting(SeatingEventRequest $request): JsonResponse
    {
        return $this->respond($this->seatingService->cancelVoting($this->eventId($request)));
    }

    /**
     * 보드 조회 쿼리 (eventId, roundNo). roundNo < 0 이면 서비스가 현재 턴을 고른다.
     *
     * @return array{0:int, 1:int}
     */
    private function boardQuery(): array
    {
        return [(int) $this->request->input('eventId'), (int) $this->request->input('roundNo')];
    }

    private function eventId(SeatingEventRequest $request): int
    {
        return (int) $request->validated('event_id');
    }
}
