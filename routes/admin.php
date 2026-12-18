<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Rotation\AfterController;
use App\Http\Controllers\Rotation\CalculatorController;
use App\Http\Controllers\Rotation\DetailPageController;
use App\Http\Controllers\Rotation\EventController;
use App\Http\Controllers\Rotation\EventMessageController;
use App\Http\Controllers\Rotation\GuideController;
use App\Http\Controllers\Rotation\MatchController;
use App\Http\Controllers\Rotation\MeetingHistoryController;
use App\Http\Controllers\Rotation\MonthlyRevenueController;
use App\Http\Controllers\Rotation\PaybackController;
use App\Http\Controllers\Rotation\PromotionController;
use App\Http\Controllers\Rotation\QrController;
use App\Http\Controllers\Rotation\RevenueController;
use App\Http\Controllers\Rotation\RosterController;
use App\Http\Controllers\Rotation\SeatingController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\K6Controller;

Route::middleware('role')->group(function () {
    Route::middleware('admin:login')->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::delete('/dashboard/log', [DashboardController::class, 'deleteLog'])->name('dashboard.log.delete');
        Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

        // 회원 → 관리자 요청하기 (플로팅 위젯)
        Route::prefix('requests')->name('requests.')->group(function () {
            Route::get('/', [\App\Http\Controllers\AdminRequestController::class, 'index'])->name('index');
            Route::get('/list', [\App\Http\Controllers\AdminRequestController::class, 'listData'])->name('list');
            Route::patch('/{id}/read', [\App\Http\Controllers\AdminRequestController::class, 'markRead'])->whereNumber('id')->name('read');
            Route::patch('/hide-all', [\App\Http\Controllers\AdminRequestController::class, 'hideAll'])->name('hideAll');
            Route::patch('/{id}/hide', [\App\Http\Controllers\AdminRequestController::class, 'hide'])->whereNumber('id')->name('hide');
            Route::patch('/{id}/reply', [\App\Http\Controllers\AdminRequestController::class, 'reply'])->whereNumber('id')->name('reply');
            Route::patch('/read-all', [\App\Http\Controllers\AdminRequestController::class, 'markAllRead'])->name('readAll');
        });

        Route::prefix("erd")->name('erd.')->group(base_path("routes/erd.php"));

        // 관리자 사용 설명서 — 서비스 순서도·로직·기능별 사용법 (예전 헤더 모달을 페이지로 이동)
        Route::get('/manual', [GuideController::class, 'manual'])->name('manual');
        // 핵심 요약 — 앱(참가자) 기능·입장등록·음료 선택까지 순서대로 자세히 풀어 쓴 한 장짜리 순서도
        Route::get('/manual/summary', [GuideController::class, 'manualSummary'])->name('manual.summary');
        // 개발 문서 — 실시간(WebSocket) 가이드: 따라하기 튜토리얼 · 코드 구조 · 채널/이벤트 지도
        Route::get('/dev/realtime', [GuideController::class, 'devRealtime'])->name('dev.realtime');

        // 로테이션 소개팅 관리 (행사 목록 / 당일 운영[체크인·로테이션 진행] / 홍보 / 안내 / 분석·도구)
        // 정산 — 행사별 매출 · 손익 현황 (종료된 행사 순이익 합계 - 운영 지출 = 최종 순이익, 월 · 연 · 기간)
        Route::prefix('finance')->name('finance.')->group(function () {
            // 사이드바 "행사별 매출" 진입점 — 지금 운영할 행사의 매출 화면으로 이동한다.
            Route::get('/revenue', [RevenueController::class, 'revenueCurrent'])->name('revenue.current');

            // 행사별 매출 — 결제 합계 · 수수료 · 페이백 · 비용 · 순이익 (+ 결제 유형 · 페이백 비율 변경)
            Route::prefix('event')->name('event.')->group(function () {
                Route::get('/{id}/revenue', [RevenueController::class, 'revenueIndex'])->whereNumber('id')->name('revenue');
                Route::get('/{id}/revenue/data', [RevenueController::class, 'revenueData'])->whereNumber('id')->name('revenue.data');
                Route::put('/{id}/costs', [RevenueController::class, 'costSave'])->whereNumber('id')->name('costs.save');
                Route::patch('/{id}/rosters/{rosterId}/pay-type', [RevenueController::class, 'rosterPayType'])->whereNumber('id')->whereNumber('rosterId')->name('rosters.payType');
                Route::patch('/{id}/rosters/{rosterId}/payback-rate', [RevenueController::class, 'rosterPaybackRate'])->whereNumber('id')->whereNumber('rosterId')->name('rosters.paybackRate');
            });

            Route::prefix('monthly-revenue')->name('monthlyRevenue.')->group(function () {
                Route::get('/', [MonthlyRevenueController::class, 'monthlyIndex'])->name('index');
                Route::get('/data', [MonthlyRevenueController::class, 'monthlyData'])->name('data');
                Route::post('/expenses', [MonthlyRevenueController::class, 'expenseStore'])->name('expenses.store');
                Route::put('/expenses/{expenseId}', [MonthlyRevenueController::class, 'expenseUpdate'])->whereNumber('expenseId')->name('expenses.update');
                Route::delete('/expenses/{expenseId}', [MonthlyRevenueController::class, 'expenseDelete'])->whereNumber('expenseId')->name('expenses.delete');
            });
        });

        Route::prefix('rotation')->name('rotation.')->group(function () {
            // 사이드바 "체크인" 진입점 — 지금 운영할 행사의 체크인 화면으로 이동한다.
            Route::get('/checkin', [RosterController::class, 'checkinCurrent'])->name('checkin.current');
            // 사이드바 "페이백 관리" 진입점 — 지금 운영할 행사의 페이백 화면으로 이동한다.
            Route::get('/payback', [PaybackController::class, 'paybackCurrent'])->name('payback.current');

            Route::prefix('event')->name('event.')->group(function () {
                Route::get('/', [EventController::class, 'eventIndex'])->name('index');
                Route::get('/list', [EventController::class, 'eventList'])->name('list');
                // 방문 통계: 방문 횟수 구간(2~5번, 6번 이상)별 사람 목록 (모달)
                Route::get('/visit-people', [EventController::class, 'visitPeople'])->name('visitPeople');
                Route::get('/create', [EventController::class, 'eventCreate'])->name('create');
                Route::post('/store', [EventController::class, 'eventStore'])->name('store');
                Route::delete('/delete', [EventController::class, 'eventDelete'])->name('delete');
                // 사이드바 "행사 상세" 진입점 — 지금 운영할 행사의 상세 화면으로 이동한다.
                Route::get('/current', [EventController::class, 'eventDetailCurrent'])->name('detail.current');
                // [운영 전용] 모든 행사 데이터를 개발 DB(DEV_DB_*)로 옮기고 개발 DB의 행사 관련 데이터는 교체 (최고관리자 · 운영 환경에서만 동작)
                Route::post('/sync-dev', [EventController::class, 'eventSyncToDev'])->middleware(['superAdmin', 'throttle:3,1'])->name('syncDev');
                Route::get('/{id}', [EventController::class, 'eventDetail'])->whereNumber('id')->name('detail');
                Route::put('/{id}', [EventController::class, 'eventUpdate'])->whereNumber('id')->name('update');
                // 음료 선택지 설정 (1:1 소개팅)
                Route::put('/{id}/drinks', [EventController::class, 'eventDrinkSave'])->whereNumber('id')->name('drinks.save');
                Route::get('/{id}/messages/list', [EventMessageController::class, 'eventMessageList'])->whereNumber('id')->name('messages.list');
                Route::get('/{id}/messages/recipients', [EventMessageController::class, 'eventMessageRecipients'])->whereNumber('id')->name('messages.recipients');
                Route::post('/{id}/messages/send', [EventMessageController::class, 'eventMessageSend'])->whereNumber('id')->name('messages.send');
                // 체크인 명단 — 행사별 (닉네임·플랫폼·성별, 전화번호 없음)
                Route::get('/{id}/checkin', [RosterController::class, 'checkinIndex'])->whereNumber('id')->name('checkin');
                Route::get('/{id}/rosters', [RosterController::class, 'rosterList'])->whereNumber('id')->name('rosters.list');
                Route::post('/{id}/rosters', [RosterController::class, 'rosterAdd'])->whereNumber('id')->name('rosters.add');
                Route::put('/{id}/rosters/{rosterId}', [RosterController::class, 'rosterUpdate'])->whereNumber('id')->whereNumber('rosterId')->name('rosters.update');
                Route::delete('/{id}/rosters', [RosterController::class, 'rosterDelete'])->whereNumber('id')->name('rosters.delete');
                Route::patch('/{id}/rosters/{rosterId}/check-in', [RosterController::class, 'rosterToggleCheckIn'])->whereNumber('id')->whereNumber('rosterId')->name('rosters.checkIn');
                Route::patch('/{id}/rosters/{rosterId}/ticket', [RosterController::class, 'rosterSetTicket'])->whereNumber('id')->whereNumber('rosterId')->name('rosters.ticket');
                // 참석자 이탈(환불) 처리 — 환불 비율(80/100) 입금 완료 + 좌석·번호표 해제 (번호표 재사용 가능)
                Route::post('/{id}/rosters/{rosterId}/leave', [RosterController::class, 'rosterLeave'])->whereNumber('id')->whereNumber('rosterId')->name('rosters.leave');
                // 이탈(환불) 처리 원복 — 환불 입금 완료 취소 + 번호표·테이블·좌석 복구
                Route::post('/{id}/rosters/{rosterId}/restore', [RosterController::class, 'rosterRestore'])->whereNumber('id')->whereNumber('rosterId')->name('rosters.restore');
                // [개발용] 체크인된 사람 기준 입장등록 더미 생성 (최고관리자 전용)
                Route::post('/{id}/rosters/dev-seed', [RosterController::class, 'rosterDevSeed'])->whereNumber('id')->middleware('superAdmin')->name('rosters.devSeed');
                // [개발용] 더미 체크인 명단 추가 / 미도착 전체 더미 체크인 (최고관리자 전용 · 운영 환경에선 컨트롤러가 거부)
                Route::post('/{id}/rosters/dev-seed-rosters', [RosterController::class, 'rosterDevSeedRosters'])->whereNumber('id')->middleware('superAdmin')->name('rosters.devSeedRosters');
                Route::post('/{id}/rosters/dev-check-in', [RosterController::class, 'rosterDevCheckIn'])->whereNumber('id')->middleware('superAdmin')->name('rosters.devCheckIn');
                Route::get('/{id}/matches/list', [MatchController::class, 'eventMatchList'])->whereNumber('id')->name('matches.list');
                // 1:1 애프터 결과 — 서로 선택한 쌍 · 한쪽만 선택 · 미선택 (마감 전에도 현재 선택 기준으로 조회)
                Route::get('/{id}/afters/list', [AfterController::class, 'afterList'])->whereNumber('id')->name('afters.list');
                // 페이백 관리 — 페이백(100%/80%) 대상 · 계좌 · 입금 처리. 참가비·할인율은 행사 정보에서 설정, 노쇼는 체크인 명단 기준
                Route::get('/{id}/payback', [PaybackController::class, 'paybackIndex'])->whereNumber('id')->name('payback');
                Route::get('/{id}/paybacks', [PaybackController::class, 'paybackList'])->whereNumber('id')->name('paybacks.list');
                Route::post('/{id}/paybacks', [PaybackController::class, 'paybackAdd'])->whereNumber('id')->name('paybacks.add');
                Route::put('/{id}/paybacks/{paybackId}', [PaybackController::class, 'paybackUpdate'])->whereNumber('id')->whereNumber('paybackId')->name('paybacks.update');
                Route::patch('/{id}/paybacks/{paybackId}/transfer', [PaybackController::class, 'paybackTransfer'])->whereNumber('id')->whereNumber('paybackId')->name('paybacks.transfer');
                Route::delete('/{id}/paybacks/{paybackId}', [PaybackController::class, 'paybackDelete'])->whereNumber('id')->whereNumber('paybackId')->name('paybacks.delete');
                // 매출 — 결제 합계(노쇼 포함, 무료 제외) · 플랫폼 수수료 · 페이백 · 비용 · 순이익
                // 참여자 정보 수정 (번호표·성별·테이블은 체크인에서만)
                // 음료 전달 완료 체크/해제 (1:1)
                Route::patch('/{id}/members/{memberId}/drink-served', [EventController::class, 'eventMemberDrinkServed'])->whereNumber('id')->whereNumber('memberId')->name('members.drinkServed');
                // 회원 상세 모달용 데이터 조회 (로테이션 진행 화면 등에서 필요할 때 불러온다)
                Route::get('/{id}/members/{memberId}', [EventController::class, 'eventMemberShow'])->whereNumber('id')->whereNumber('memberId')->name('members.show');
                Route::put('/{id}/members/{memberId}', [EventController::class, 'eventMemberUpdate'])->whereNumber('id')->whereNumber('memberId')->name('members.update');
                // 관리자가 해당 회원으로 바로 로그인 (새 탭으로 회원 홈 이동, 기존 회원 로그인은 덮어씀)
                Route::post('/{id}/members/{memberId}/impersonate', [EventController::class, 'eventMemberImpersonate'])->whereNumber('id')->whereNumber('memberId')->name('members.impersonate');
                Route::get('/{id}/members/{memberId}/voters/list', [MatchController::class, 'eventMemberVoterList'])->whereNumber('id')->whereNumber('memberId')->name('members.voters.list');
                Route::get('/{id}/members/{memberId}/voted/list', [MatchController::class, 'eventMemberVotedList'])->whereNumber('id')->whereNumber('memberId')->name('members.voted.list');
            });

            Route::prefix('seating')->name('seating.')->group(function () {
                Route::get('/', [SeatingController::class, 'seatingIndex'])->name('index');
                Route::get('/data', [SeatingController::class, 'seatingData'])->name('data');
                Route::get('/board', [SeatingController::class, 'seatingBoard'])->name('board');
                // 투표 참여 현황 — 매칭 진행 중 성별별 투표 완료 수(주기 조회)
                Route::get('/vote-progress', [SeatingController::class, 'seatingVoteProgress'])->name('voteProgress');
                Route::get('/members', [SeatingController::class, 'seatingMembers'])->name('members');
                Route::post('/store', [SeatingController::class, 'seatingStore'])->name('store');
                Route::post('/rotate', [SeatingController::class, 'seatingRotate'])->name('rotate');
                // 로테이션 횟수(총 턴 수) 지정 — 테이블 수와 별개로 k턴에서 종료
                Route::post('/rotation-limit', [SeatingController::class, 'seatingRotationLimit'])->name('rotationLimit');
                // 0턴 테이블 최적화 — 성별마다 홈 테이블을 고르게 재배정 (apply=1 저장 / 아니면 미리보기)
                Route::post('/auto-arrange', [SeatingController::class, 'seatingAutoArrange'])->name('autoArrange');
                // 테이블 1개 삭제 — 진행 중에도 남자들의 현재 자리가 유지되도록 홈 테이블 재계산
                Route::delete('/table', [SeatingController::class, 'seatingTableDelete'])->name('tableDelete');
                // 테이블 추가 — 진행 중에도 남자들의 현재 자리가 유지되도록 홈 테이블 재계산
                Route::post('/table', [SeatingController::class, 'seatingTableAdd'])->name('tableAdd');
                Route::post('/rotate-back', [SeatingController::class, 'seatingRotateBack'])->name('rotateBack');
                // 시작 전(0턴)으로 바로 되돌리기
                Route::post('/rotate-reset', [SeatingController::class, 'seatingRotateReset'])->name('rotateReset');
                Route::post('/finish', [SeatingController::class, 'seatingFinish'])->name('finish');
                Route::post('/close-voting', [SeatingController::class, 'seatingCloseVoting'])->name('closeVoting');
                Route::post('/cancel-closing', [SeatingController::class, 'seatingCancelClosing'])->name('cancelClosing');
                // 1:1 애프터 선택 마감 — 마지막 턴에서 마감하면 참가자에게 상호 선택 번호가 공개된다
                Route::post('/close-after', [AfterController::class, 'afterClose'])->name('closeAfter');
                // 매칭 시작 취소 — 매칭중(V)→진행(S), 투표 데이터 삭제 (와인파티)
                Route::post('/cancel-voting', [SeatingController::class, 'seatingCancelVoting'])->name('cancelVoting');
                // 종료(X) 되돌리기 — 실수 종료 복구 (와인파티→V, 1:1→S)
                Route::post('/reopen', [SeatingController::class, 'seatingReopen'])->name('reopen');
                Route::delete('/delete', [SeatingController::class, 'seatingDelete'])->name('delete');
            });

            // 상세페이지 디자이너 — HTML 에디터로 꾸미고 이미지(PNG)로 다운로드
            Route::prefix('detail')->name('detail.')->group(function () {
                Route::get('/', [DetailPageController::class, 'detailIndex'])->name('index');
                // 명단 자동 채움 — 체크인 명단(키·년생·직업)을 행사 단위로 불러온다
                Route::get('/roster-source', [DetailPageController::class, 'rosterSourceEvents'])->name('rosterSource.events');
                Route::get('/roster-source/{id}', [DetailPageController::class, 'rosterSourcePeople'])
                    ->whereNumber('id')->name('rosterSource.people');
                // 저장 목록(유형별 다중 스냅샷) — 목록/추가/불러오기/업데이트/삭제
                Route::get('/saves', [DetailPageController::class, 'detailSaveList'])->name('saves.list');
                Route::post('/saves', [DetailPageController::class, 'detailSaveStore'])->name('saves.store');
                Route::get('/saves/{id}', [DetailPageController::class, 'detailSaveShow'])
                    ->whereNumber('id')->name('saves.show');
                Route::post('/saves/{id}', [DetailPageController::class, 'detailSaveUpdate'])
                    ->whereNumber('id')->name('saves.update');
                Route::delete('/saves/{id}', [DetailPageController::class, 'detailSaveDelete'])
                    ->whereNumber('id')->name('saves.delete');
            });

            // 초대 멘트 — 유형(와인/1:1)·성별·무료 여부에 따라 초대 메시지 문구를 복사한다.
            Route::get('/invite', [PromotionController::class, 'inviteIndex'])->name('invite');

            // 종료 후기 피드 — 행사가 끝나면 플랫폼(문토 · 프립)에 올릴 1:1 이미지와 글을 만든다.
            Route::get('/feed', [PromotionController::class, 'feedIndex'])->name('feed');
            Route::get('/feed/{id}/data', [PromotionController::class, 'feedData'])->whereNumber('id')->name('feed.data');

            // QR 코드 설정 — 연결 대상 URL 을 등록하면 공개 주소(/qr/{code})가 발급된다.
            Route::prefix('qr')->name('qr.')->group(function () {
                Route::get('/', [QrController::class, 'qrIndex'])->name('index');
                Route::post('/store', [QrController::class, 'qrStore'])->name('store');
                Route::delete('/delete', [QrController::class, 'qrDelete'])->name('delete');
            });

            // 참가자 안내 슬라이드 — 행사장에서 PPT 처럼 띄워 서비스 이용안내/룰/대화 주제를 안내한다.
            Route::prefix('guide')->name('guide.')->group(function () {
                Route::get('/{type?}', [GuideController::class, 'guideIndex'])
                    ->where('type', 'wine|solo')
                    ->name('index');
                // 채팅방 공지 문구 — 행사 시간/타입에 맞춰 자동 생성, 복사해서 채팅방에 붙여넣기
                Route::get('/notice', [GuideController::class, 'guideNotice'])->name('notice');
                // 이모지 모음 — 자주 쓰는 이모지를 눌러 바로 복사
                Route::get('/emoji', [GuideController::class, 'emoji'])->name('emoji');
                // 호스트 발표 멘트 편집 — 유형별 대본을 섹션 단위로 편집/저장(DB)
                Route::get('/script', [GuideController::class, 'scriptIndex'])->name('script');
                Route::post('/script', [GuideController::class, 'scriptSave'])->name('script.save');
            });

            // 공개 페이지 모음 — 공개 게임/안내 슬라이드/호스트 멘트 등 외부 공유용 링크를 한 곳에 모아 보여준다.
            Route::get('/public-hub', [GuideController::class, 'publicHub'])->name('public-hub');

            // 만남 이력 조회 — 전화번호(정확 일치) 기준. 만남 = 같은 행사 공동 참여.
            Route::prefix('history')->name('history.')->group(function () {
                // 만남 이력 기본 조회 (번호 1개 → 함께 참여한 상대)
                Route::get('/', [MeetingHistoryController::class, 'historyIndex'])->name('index');
                Route::get('/search', [MeetingHistoryController::class, 'historySearch'])->name('search');
                Route::get('/event', [MeetingHistoryController::class, 'eventHistory'])
                    ->middleware('role:admin.rotation.event.detail')->name('event');
                // 만남 이력 상세 조회 (번호 2개 → 두 사람의 만남 이력)
                Route::get('/detail', [MeetingHistoryController::class, 'historyDetailIndex'])->name('detail');
                Route::get('/detail/data', [MeetingHistoryController::class, 'historyDetailData'])->name('detail.data');
            });

            // 손익분기점 계산기 — 객단가/비용 항목(기타 추가금 포함)으로 1인당 흑자전환 참가비를 계산한다. 입력값은 저장/불러오기 가능.
            Route::prefix('bep')->name('bep.')->group(function () {
                Route::get('/', [CalculatorController::class, 'bepIndex'])->name('index');
                Route::get('/list', [CalculatorController::class, 'bepList'])->name('list');
                Route::post('/store', [CalculatorController::class, 'bepStore'])->name('store');
                Route::delete('/delete', [CalculatorController::class, 'bepDelete'])->name('delete');
            });

            // N빵(수익 정산) 계산기 — 총수입에서 각자 지출을 돌려받고 남은 순이익을 지분대로 나눈다. 계산은 클라이언트에서 수행.
            Route::get('/split', [CalculatorController::class, 'splitIndex'])->name('split.index');
        });

        Route::prefix('role')->name('role.')->group(function () {
            Route::prefix('route')->name('route.')->group(function () {
                Route::get('/', [AdminController::class, 'roleRouteIndex'])->name('index');
                Route::get('/list', [AdminController::class, 'roleRouteList'])->name('list');
                Route::get('/{id?}', [AdminController::class, 'roleRouteInfo'])->name('info');
                Route::post('/store', [AdminController::class, 'roleRouteStore'])->name('store');
                Route::delete('/delete', [AdminController::class, 'roleRouteDelete'])->name('delete');
                Route::patch('/update', [AdminController::class, 'roleRouteUpdate'])->name('update');
            });

            Route::get('/', [AdminController::class, 'roleIndex'])->name('index');
            Route::get('/list', [AdminController::class, 'roleList'])->name('list');
            Route::get('/{id?}', [AdminController::class, 'roleInfo'])->name('info');
            Route::post('/store', [AdminController::class, 'roleStore'])->name('store');
            Route::delete('/delete', [AdminController::class, 'roleDelete'])->name('delete');
        });

        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::get('/list', [AdminController::class, 'list'])->name('list');
        Route::get('/view/{id?}', [AdminController::class, 'view'])->name('view');
        Route::post('/store', [AdminController::class, 'store'])->name('store');
        Route::delete('/delete', [AdminController::class, 'delete'])->name('delete');
        Route::patch('/active', [AdminController::class, 'updateActive'])->name('updateActive');
        Route::post('/impersonate/{admin}', [AdminController::class, 'impersonate'])->name('impersonate');
        Route::post('/impersonate-leave', [AdminController::class, 'leaveImpersonation'])->name('impersonate.leave');

        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('/icons', function () {
                return view('icons');
            })->name('icons');

            // 텔레그램 메시지 전달 on/off (최고관리자 전용) — 헤더 토글에서 호출
            Route::prefix('telegram')->name('telegram.')->middleware('superAdmin')->group(function () {
                Route::post('/toggle', [AdminController::class, 'toggleTelegram'])->name('toggle');
            });
            Route::get('/general', function () {
                return view('setting-general');
            })->name('general');
            Route::prefix('k6')->name('k6.')->group(function () {
                Route::get('/', [K6Controller::class, 'index'])->name('index');
                Route::post('/run', [K6Controller::class, 'run'])->name('run');
                Route::post('/install', [K6Controller::class, 'installK6'])->name('install');
            });
            Route::get('/security', function () {
                return abort(404);
            })->name('security');

            Route::prefix('notifications')->name('notifications.')->group(function () {
                Route::get('/email', function () {
                    return abort(404);
                })->name('email');
                Route::get('/sms', function () {
                    return abort(404);
                })->name('sms');
            });
        });

    });

    Route::middleware('admin:guest')->group(function () {
        Route::get('/login', [LoginController::class, 'show'])->name('show');
        Route::post('/login', [LoginController::class, 'login'])->name('login');

        Route::get('/auto-login', [LoginController::class, 'autoLogin'])->name('auto-login');
    });
});
