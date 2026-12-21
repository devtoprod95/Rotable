<?php

use App\Http\Middleware\RoleMiddleware;
use App\Models\Admin;
use App\Models\Member;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
*/

// 회원 개인 채팅 채널. 본인(web 가드로 인증된 회원)만 구독할 수 있다.
Broadcast::channel('chat.{memberId}', function (Member $member, int $memberId) {
    return (int) $member->id === $memberId;
}, ['guards' => ['web']]);

// 행사 상태 변경 신호만 전달한다. 좌석 데이터는 각 화면의 권한이 적용된 API에서 다시 조회한다.
Broadcast::channel('event-rotation.{eventId}', function (Member|Admin $user, int $eventId): bool {
    if ($user instanceof Member && (int) $user->event_id === $eventId) {
        return true;
    }

    // 대리 로그인 중에는 회원과 관리자 세션이 함께 존재할 수 있다.
    $admin = auth('admin')->user();

    return $admin && RoleMiddleware::allowsRoute($admin, 'admin.rotation.seating.data');
}, ['guards' => ['web', 'admin']]);

// 테이블 단위 익명 Yes/No 투표 게임 채널.
// 같은 행사 && "지금 그 테이블에 앉아 있는" 회원만 구독할 수 있다.
// (투표 신호만 오가며 서버에 저장하지 않는 휘발성 데이터)
Broadcast::channel('table-poll.{eventId}.{tableNo}', function (Member $member, int $eventId, int $tableNo) {
    return (int) $member->event_id === $eventId
        && $member->currentTableNo() === $tableNo;
}, ['guards' => ['web']]);

// 테이블 할리갈리 게임 채널. Yes/No 투표와 같은 조건(같은 행사 && 현재 그 테이블 착석)으로 보호한다.
Broadcast::channel('table-halli.{eventId}.{tableNo}', function (Member $member, int $eventId, int $tableNo) {
    return (int) $member->event_id === $eventId
        && $member->currentTableNo() === $tableNo;
}, ['guards' => ['web']]);

// 테이블 라이어 게임 채널. 할리갈리와 같은 조건(같은 행사 && 현재 그 테이블 착석)으로 보호한다.
Broadcast::channel('table-liar.{eventId}.{tableNo}', function (Member $member, int $eventId, int $tableNo) {
    return (int) $member->event_id === $eventId
        && $member->currentTableNo() === $tableNo;
}, ['guards' => ['web']]);
