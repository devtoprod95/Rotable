<?php

use App\Http\Controllers\Auth\MemberAuthController;
use App\Http\Controllers\MemberPageController;
use App\Http\Controllers\Rotation\GuideController;
use App\Http\Middleware\RedirectIfRegistered;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\QrRedirectController;

/*
|--------------------------------------------------------------------------
| 유저(회원) 영역 - member 가드(web) 기반, 관리자 영역과 분리
|--------------------------------------------------------------------------
*/

// 소개팅 랜딩 (게스트 포함 누구나)
Route::get('/', [MemberPageController::class, 'landing'])->name('landing');

// QR 코드 공개 리다이렉트 — 관리자가 설정한 대상 URL 로 이동한다. (게스트 포함 누구나)
Route::get('/qr/{code}', [QrRedirectController::class, 'redirect'])
    ->where('code', '[A-Za-z0-9]+')
    ->name('qr.redirect');

// 참가자 안내 슬라이드 공개 페이지 (비인증) — /public/guide 또는 /public/guide/{type}(wine|solo)
// 공개 미니게임 — 로그인/테이블 없이 "지금 이 페이지에 접속한 사람들"끼리 즐기는 버전.
Route::prefix('public')->name('public.')->group(function () {
    Route::get('/guide/{type?}', [GuideController::class, 'guidePublic'])
        ->where('type', 'wine|solo')
        ->name('guide');

    // 사용법 안내 — 매칭 선택/애프터 선택 방법을 앱 화면처럼 그려 보여준다. 채팅방 공지에 주소를 넣어 안내한다.
    Route::get('/usage/{type?}', [GuideController::class, 'usagePublic'])
        ->where('type', 'wine|solo')
        ->name('usage');

    // 체험 데모 — 1:1 참가자 앱 화면을 가짜 데이터로 직접 눌러 본다. (저장 없음)
    Route::get('/demo/solo', [GuideController::class, 'demoPublic'])->name('demo');

    // 호스트 발표 멘트(대본) — 안내 슬라이드를 보며 읽는 진행 멘트. 핸드폰으로 보기 좋은 단일 페이지.
    Route::get('/script/{type?}', [GuideController::class, 'scriptPublic'])
        ->where('type', 'wine|solo')
        ->name('script');

    // 홍보(신청 안내) — /public/promo 또는 /public/promo/{type}(wine|one). 문토·프립 신청 페이지로 연결.
    Route::get('/promo/{type?}', [\App\Http\Controllers\PublicPromoController::class, 'index'])
        ->where('type', 'wine|one')
        ->name('promo');

    Route::get('/games', [\App\Http\Controllers\PublicGameController::class, 'index'])->name('games');
    Route::get('/games/{slug}', [\App\Http\Controllers\PublicGameController::class, 'show'])
        ->where('slug', '[a-z0-9-]+')
        ->name('games.show');

    // 공개 Yes/No — 저장 없는 휘발성 집계(Redis) + public 채널 브로드캐스트.
    Route::post('/games/poll/vote', [\App\Http\Controllers\PublicGameController::class, 'pollVote'])
        ->middleware('throttle:120,1')->name('games.poll.vote');
    Route::post('/games/poll/next', [\App\Http\Controllers\PublicGameController::class, 'pollNext'])
        ->middleware('throttle:120,1')->name('games.poll.next');
    // 공개 할리갈리 — 전역 단일 방(Redis) + public 채널 브로드캐스트.
    Route::post('/games/halli/action', [\App\Http\Controllers\PublicGameController::class, 'halliAction'])
        ->middleware('throttle:600,1')->name('games.halli.action');
    // 공개 라이어 게임 — 전역 단일 방(Redis) + public 채널 브로드캐스트.
    Route::post('/games/liar/action', [\App\Http\Controllers\PublicGameController::class, 'liarAction'])
        ->middleware('throttle:600,1')->name('games.liar.action');
    // 공개 4목 — 전역 단일 방(Redis) + public 채널 브로드캐스트.
    Route::post('/games/connect-four/action', [\App\Http\Controllers\PublicGameController::class, 'connectFourAction'])
        ->middleware('throttle:600,1')->name('games.connect-four.action');
    // 접속자 수 하트비트(presence 대체) — 클라가 주기적으로 핑.
    Route::post('/games/poll/heartbeat', [\App\Http\Controllers\PublicGameController::class, 'pollHeartbeat'])
        ->middleware('throttle:120,1')->name('games.poll.heartbeat');
});

// (구) /guide → /public/guide 로 영구 이동. 기존 QR/링크 보존용 리다이렉트.
Route::permanentRedirect('/guide', '/public/guide');
Route::get('/guide/{type}', function (string $type) {
    return redirect()->route('public.guide', ['type' => $type], 301);
})->where('type', 'wine|solo');

// 입장/입장등록 화면.
// 이미 등록(로그인)된 회원은 메인(홈)으로 보낸다. (단, 예외 이름 회원은 접근 허용)
Route::middleware(RedirectIfRegistered::class)->group(function () {
    // 입장등록은 행사별 QR(/register/{행사id})로 진입한다. 회차 선택 없이 해당 행사에 바로 등록.
    Route::get('/register/{eventId?}', [MemberAuthController::class, 'showRegister'])
        ->whereNumber('eventId')
        ->name('register');
    Route::post('/register', [MemberAuthController::class, 'register']);
    Route::get('/login', [MemberAuthController::class, 'showLogin'])->name('member.login');
    Route::post('/login', [MemberAuthController::class, 'login']);
});

// 관리자 문의하기 — 입장 가능한 회차가 없을 때 등, 게스트가 운영진에게 남기는 문의.
// 텔레그램으로 전송된다. (스팸 방지 throttle)
Route::get('/contact-us', [MemberAuthController::class, 'showContact'])->name('member.contact.page');
Route::post('/contact', [MemberAuthController::class, 'contact'])
    ->middleware('throttle:5,1')
    ->name('member.contact');

// 로그인한 유저만
Route::middleware(['auth:web', \App\Http\Middleware\EnsureMemberAccessAllowed::class])->group(function () {
    Route::get('/home', [MemberPageController::class, 'home'])->name('home');
    // 내 상세카드 (헤더 '내 카드' 버튼) — 상대가 보는 모양 그대로 내 프로필을 JSON 으로
    Route::get('/me/profile', [MemberPageController::class, 'myProfile'])->name('me.profile');
    Route::get('/chats', [MemberPageController::class, 'chats'])->name('chats');
    Route::post('/chats/messages', [MemberPageController::class, 'sendMessage'])->name('chats.messages.send');
    Route::post('/chats/messages/read', [MemberPageController::class, 'markMessagesRead'])->name('chats.messages.read');
    // 어필 — 1:1 소개팅 전용, 매칭 결과(종료) 뒤 매칭되지 않은 이성에게 1회, 익명 아님
    Route::get('/notes', [MemberPageController::class, 'notes'])->name('notes');
    Route::post('/notes', [MemberPageController::class, 'sendNote'])
        ->middleware('throttle:10,1')
        ->name('notes.send');
    Route::get('/votes', [MemberPageController::class, 'votes'])->name('votes');
    Route::post('/votes', [MemberPageController::class, 'saveVotes'])
        ->middleware('throttle:20,1')
        ->name('votes.save');
    // 1:1 애프터 선택 — 마지막 턴에 이성 1명 확정(수정 불가). 마감 후 상호 선택하면 번호 공개
    Route::post('/after', [MemberPageController::class, 'saveAfter'])
        ->middleware('throttle:10,1')
        ->name('after.save');
    // 매칭 결과 리뷰 인증 이미지 업로드 — 종료(X) + 리뷰 게이트 ON 일 때, 결과를 보기 전에 올린다.
    // 이미지 "형식"만 검증하고(진위 미검사) 저장한 뒤, 결과 게이트 통과 플래그(result_reviewed_at)를 기록한다.
    Route::post('/votes/review', [MemberPageController::class, 'submitReview'])
        ->middleware('throttle:10,1')
        ->name('votes.review');
    Route::get('/requests', [MemberPageController::class, 'requests'])->name('requests');
    // 질문카드 — 1:1 소개팅 전용 (와인파티는 홈으로 돌려보낸다)
    Route::get('/questions', [MemberPageController::class, 'questions'])->name('questions');
    Route::get('/games', [MemberPageController::class, 'games'])->name('games');
    Route::get('/games/{slug}', [MemberPageController::class, 'gameShow'])
        ->where('slug', '[a-z0-9-]+')
        ->name('games.show');
    // 테이블 익명 Yes/No 투표 게임 - 저장 없는 실시간 신호(브로드캐스트)만 발생.
    Route::post('/games/table-poll/vote', [MemberPageController::class, 'tablePollVote'])
        ->middleware('throttle:60,1')
        ->name('games.table-poll.vote');
    Route::post('/games/table-poll/next', [MemberPageController::class, 'tablePollNext'])
        ->middleware('throttle:60,1')
        ->name('games.table-poll.next');
    // 테이블 할리갈리 - 서버(Redis)가 상태를 관리하고 변경 시 같은 테이블에 브로드캐스트.
    Route::post('/games/halli/action', [MemberPageController::class, 'halliAction'])
        ->middleware('throttle:240,1')
        ->name('games.halli.action');
    // 테이블 라이어 게임 - 서버(Redis)가 상태를 관리하고 변경 시 같은 테이블에 브로드캐스트.
    Route::post('/games/liar/action', [MemberPageController::class, 'liarAction'])
        ->middleware('throttle:240,1')
        ->name('games.liar.action');
    Route::post('/requests', [MemberPageController::class, 'sendRequest'])
        ->middleware('throttle:5,1')
        ->name('requests.send');
    Route::post('/logout', [MemberAuthController::class, 'logout'])->name('member.logout');
});

Route::prefix("admin")->name('admin.')->group(base_path("routes/admin.php"));
