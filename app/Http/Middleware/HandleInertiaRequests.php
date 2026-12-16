<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var \App\Models\Member|null $member */
        $member = $request->user('web');

        // nav 분기용 행사 정보(타입/상태)를 한 번만 조회한다.
        // 전체 컬럼을 한 번만 읽어 요청 속성에 두고, 컨트롤러가 같은 요청 안에서 다시 조회하지 않게 재사용한다.
        $event = $member
            ? \App\Models\EventRound::find($member->event_id)
            : null;

        // 결과 발표 예약 시각이 지났는데 아직 종료되지 않았으면 여기서 바로 종료하고 최신 상태를 다시 읽는다.
        // (큐·스케줄러가 늦어도 참가자 화면이 "집계 중"에 멈추지 않게. 모든 회원 화면이 이 한 곳을 거친다)
        if ($event !== null && $event->isClosing() && $event->closing_at->isPast()
            && app(\App\Services\Rotation\SeatingService::class)->closeIfDue($event->id)) {
            $event = $event->fresh();
        }

        $request->attributes->set('member_event', $event);

        // 1:1 결과 발표 카운트다운 (홈·매칭 결과 탭 공용). 예약이 없으면 null.
        $isClosingOneToOne = $event !== null && $event->isOneToOne() && $event->isClosing();

        // 게임 탭 노출 조건: 와인파티(wine) && 대기(P)·진행중(S).
        $gameTabVisible = $event !== null
            && $event->type === \App\Models\EventRound::TYPE_WINE
            && in_array($event->status, [
                \App\Models\EventRound::STATUS_PENDING,
                \App\Models\EventRound::STATUS_STARTED,
            ], true);

        // 어필 탭 노출 조건: 1:1 소개팅이면 항상 보인다. (이용은 종료(X) 뒤에만 가능 — 화면에서 안내)
        $noteTabVisible = $event !== null && $event->type === \App\Models\EventRound::TYPE_ONE;

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $member ? [
                    'id'       => $member->id,
                    'name'     => $member->name,
                    'phone'    => $member->phone,
                    'gender'   => $member->gender,
                    'event_id' => $member->event_id,
                    // 홈 'MBTI 궁합' 버튼에서 내 MBTI 와 상대 MBTI 를 비교하는 데 쓴다.
                    'mbti'     => $member->mbti,
                ] : null,
            ],
            // 상단 카운트다운용 - 종료된 행사의 접속 가능 마감 시각(ISO 8601)과 서버 현재 시각(ms). 제한이 없으면 null.
            'accessExpiresAt' => $event?->memberAccessExpiresAt()?->toIso8601String(),
            'serverNow'       => now()->getTimestampMs(),
            // 상단 header 표시용 - 관리자가 "회원으로 로그인"한 세션인지.
            'adminImpersonating' => (bool) $request->session()->get('admin_impersonating', false),
            // 상단 header 표시용 - 로그인 회원이 참여한 행사명.
            'eventName' => $event?->title,
            // 프론트 nav/문구 분기용 - 행사 타입(wine: 와인파티, one: 1:1).
            'eventType' => $event?->type,
            // 프론트 nav 분기용 - 게임 탭을 보여줄지 여부. (서버에서 판정)
            'gameTabVisible' => $gameTabVisible,
            // 프론트 nav 분기용 - 어필 탭(1:1)을 보여줄지 여부.
            'noteTabVisible' => $noteTabVisible,
            // 1:1 결과 발표까지 남은 초 · 이번 종료 예약 식별값(예약 시각, 유닉스 초). 예약이 없으면 null.
            'closingSecs' => $isClosingOneToOne ? $event->closingRemainingSeconds() : null,
            'closingKey'  => $isClosingOneToOne ? $event->closing_at->timestamp : null,
            // 하단 nav 메시지함/어필 뱃지용 - 나에게 온 안읽은 메시지 개수.
            // 1:1 은 메시지가 곧 어필이고 어필 화면은 종료(X) 뒤에만 열리므로, 종료가 아니면(되돌린 경우 포함) 0 으로 둔다.
            'unreadCount' => fn () => ($member && ! ($noteTabVisible && $event->status !== \App\Models\EventRound::STATUS_CLOSED))
                ? \App\Models\Message::where('receiver_id', $member->id)->whereNull('read_at')->count()
                : 0,
            // 하단 nav '요청' 탭 뱃지용 - 아직 확인하지 않은 관리자 답장이 달린 요청 id 목록.
            'unreadReplyIds' => fn () => $member
                ? \App\Models\AdminRequest::query()
                    ->where('member_id', $member->id)
                    ->whereNotNull('reply_body')
                    ->whereNull('reply_read_at')
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all()
                : [],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error'   => fn () => $request->session()->get('error'),
                // 동일 메시지를 연속으로 flash 할 때도 프론트에서 매번 토스트를 띄울 수 있도록
                // success/error 가 있을 때마다 바뀌는 고유 토큰을 함께 내려준다.
                'ts'      => fn () => ($request->session()->get('success') || $request->session()->get('error'))
                    ? (string) \Illuminate\Support\Str::uuid()
                    : null,
            ],
            'bypassRedirectName' => \App\Models\Member::BYPASS_REDIRECT_NAME,
            'isProduction'       => app()->environment('production'),
        ];
    }
}
