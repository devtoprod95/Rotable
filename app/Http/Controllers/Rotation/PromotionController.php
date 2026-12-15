<?php

namespace App\Http\Controllers\Rotation;

use App\Models\EventRound;
use App\Models\Member;
use App\Services\Rotation\ReviewFeedService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 홍보 — 초대 멘트 · 종료 후기 피드. (상세페이지 디자이너·QR 은 각각 DetailPageController·QrController)
 */
class PromotionController extends RotationBaseController
{
    public function __construct(
        Request $request,
        protected ReviewFeedService $reviewFeedService,
    ) {
        parent::__construct($request);
    }

    /**
     * 초대 멘트 — 플랫폼(문토/네이버)·행사 유형·성별·혜택에 따라 초대 메시지를 조합해 복사한다.
     * 종료(X)가 아닌 행사만 셀렉트 대상으로 내려준다.
     */
    public function inviteIndex(): View
    {
        $events = EventRound::query()
            ->where('status', '!=', EventRound::STATUS_CLOSED)
            ->orderByDesc('event_time')
            ->orderByDesc('id')
            ->get(['id', 'title', 'type', 'status', 'event_time']);

        return view('admin.rotation.invite', [
            'events'      => $events,
            'typeOptions' => EventRound::typeOptions(),
        ]);
    }

    /**
     * 종료 후기 피드 — 행사가 끝난 뒤 플랫폼(문토 · 프립)에 올릴 1:1 이미지와 글을 만든다.
     * 종료(X)된 행사를 먼저, 최근 순으로 내려준다. (?eventId= 로 처음 고를 행사를 정할 수 있다)
     */
    public function feedIndex(): View
    {
        $events = EventRound::query()
            ->whereNotNull('event_time')
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [EventRound::STATUS_CLOSED])
            ->orderByDesc('event_time')
            ->get(['id', 'title', 'type', 'status', 'event_time']);

        $photos = collect(['solo', 'wine'])
            ->mapWithKeys(fn (string $type): array => [
                $type => collect(glob(public_path('images/on-site_' . $type . '*.png')) ?: [])
                    ->map(fn (string $path): string => asset('images/' . basename($path)))
                    ->sort()
                    ->values()
                    ->all(),
            ])
            ->all();

        return view('admin.rotation.feed', [
            'events'          => $events,
            'platformOptions' => Member::platformOptions(),
            'photos'          => $photos,
            'selectedId'      => (int) $this->request->input('eventId'),
        ]);
    }

    /**
     * 종료 후기 피드에 쓸 행사 숫자 (ajax).
     */
    public function feedData(int $id): JsonResponse
    {
        $event = EventRound::find($id);
        abort_if($event === null, 404);

        return response()->json($this->reviewFeedService->stats($event));
    }
}
