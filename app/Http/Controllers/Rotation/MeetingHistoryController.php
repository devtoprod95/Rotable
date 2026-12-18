<?php

namespace App\Http\Controllers\Rotation;

use App\Http\Requests\Admin\Rotation\HistoryDetailRequest;
use App\Http\Requests\Admin\Rotation\HistoryEventRequest;
use App\Http\Requests\Admin\Rotation\HistorySearchRequest;
use App\Models\EventRound;
use App\Services\Rotation\MeetingHistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * 만남 이력 조회 — 전화번호(정확 일치) 기준. 만남 = 같은 행사 공동 참여.
 */
class MeetingHistoryController extends RotationBaseController
{
    public function __construct(
        Request $request,
        protected MeetingHistoryService $meetingHistoryService,
    ) {
        parent::__construct($request);
    }

    /**
     * 기본 조회 화면. (번호 1개로 함께 참여한 상대 조회)
     */
    public function historyIndex(): View
    {
        return view('admin.rotation.history.search');
    }

    /**
     * 기본 조회 — 그 번호가 함께 참여한 상대 목록(ajax).
     */
    public function historySearch(HistorySearchRequest $request): JsonResponse
    {
        return response()->json(
            $this->meetingHistoryService->meetingPartnersByPhone((string) $request->validated('phone'))
        );
    }

    public function eventHistory(HistoryEventRequest $request): View
    {
        $events = EventRound::query()
            ->orderByDesc('event_time')
            ->orderByDesc('id')
            ->get(['id', 'title', 'event_time', 'type', 'drink_enabled', 'current_round'])
            ->keyBy('id');

        $baseEvent = $events->get($request->validated('base_event_id'));
        $memberId  = $request->validated('member_id');
        $event     = $events->get($request->validated('event_id'));
        $options   = $baseEvent ? $this->meetingHistoryService->memberOptions($baseEvent) : [];

        if ($memberId !== null && ! isset($options[$memberId])) {
            throw ValidationException::withMessages([
                'member_id' => '기준 회차 명단에서 회원을 선택해 주세요.',
            ])->redirectTo(route('admin.rotation.history.event', ['base_event_id' => $baseEvent?->id]));
        }

        $selected     = $event && $memberId ? $baseEvent->members()->findOrFail($memberId, ['id', 'phone']) : null;
        $history      = $selected ? $this->meetingHistoryService->eventHistory($selected, $event) : null;
        $profileEvent = $events->get($history['me']->event_id ?? null);

        if (! empty($history['memberLabels'])) {
            $events->only([$event->id, $profileEvent?->id ?? $event->id])
                ->filter(static fn (EventRound $round): bool => $round->usesDrinks())
                ->load('drinks:id,event_id,name');
        }

        return view('admin.rotation.history.event', [
            'events'       => $events,
            'baseEvent'    => $baseEvent,
            'options'      => $options,
            'selectedId'   => $memberId === null ? null : (int) $memberId,
            'event'        => $event,
            'me'           => $history['me'] ?? null,
            'profileEvent' => $profileEvent,
            'partners'     => $history['partners'] ?? null,
            'memberLabels' => $history['memberLabels'] ?? [],
            'isSuperAdmin' => $this->isSuperAdmin(),
        ]);
    }

    /**
     * 상세 조회 화면. (번호 2개, 쿼리스트링 phoneA/phoneB 가 있으면 초기값으로 채운다)
     */
    public function historyDetailIndex(): View
    {
        return view('admin.rotation.history.detail', [
            'initialPhoneA' => (string) $this->request->query('phoneA', ''),
            'initialPhoneB' => (string) $this->request->query('phoneB', ''),
        ]);
    }

    /**
     * 상세 조회 — 두 번호의 만남 이력 상세(ajax).
     */
    public function historyDetailData(HistoryDetailRequest $request): JsonResponse
    {
        return response()->json(
            $this->meetingHistoryService->meetingHistoryBetween(
                (string) $request->validated('phoneA'),
                (string) $request->validated('phoneB'),
            )
        );
    }
}
