@extends('layouts.app')

@section('title', '실시간(WebSocket) 가이드')

@section('content')
{{--
    실시간(WebSocket) 개발 가이드 — Laravel + Reverb + Inertia(React).
    - 한눈에 이해하기 + 실제 코드 흐름 + 셋팅/실행 명령어 + 새 기능 추가 사용법 + 코드 구조 + 채널/이벤트 지도.
    - 코드 예시는 x-code-block 컴포넌트 + verbatim 지시어로 감싸 Blade 가 해석하지 않게 한다.
      (주석 안에 지시어를 그대로 쓰면 Blade 가 짝을 잘못 찾으므로 이름만 적는다)
--}}
<style>
    /* 읽기 편하도록 본문은 크고 여유 있게: 본문 1rem / 줄간격 1.85 / 블록 사이 1.1rem 이상 */
    .rt-toc{ position:sticky; top:84px; }
    .rt-toc a{ display:block; padding:.5rem .7rem; border-radius:8px; color:#374151; text-decoration:none; font-weight:600; font-size:.92rem; }
    .rt-toc a:hover{ background:#f1f5f9; }
    .rt-sec{ scroll-margin-top:90px; }
    .rt-sec > .card-body{ padding:2rem 2.25rem; font-size:1rem; line-height:1.85; }
    .rt-sec h2{ font-size:1.4rem; font-weight:800; margin:0 0 .5rem; }
    .rt-sec p{ margin-bottom:1rem; }
    .rt-lead{ color:#6b7280; margin:0 0 1.5rem; }
    @media (max-width: 767.98px){ .rt-sec > .card-body{ padding:1.25rem 1rem; } }

    /* 튜토리얼 단계: 위에 구분선을 두고 단계 사이를 넉넉히 띄운다 */
    .rt-step{ font-weight:800; font-size:1.2rem; margin:2.75rem 0 1rem; padding-top:2rem; border-top:1px solid #e6e8eb; display:flex; align-items:center; gap:.7rem; flex-wrap:wrap; }
    .rt-step .rt-no{ flex:0 0 auto; width:2.2rem; height:2.2rem; border-radius:50%; background:#206bc4; color:#fff; font-size:1rem; display:flex; align-items:center; justify-content:center; }
    .rt-sub{ font-weight:800; font-size:1.05rem; margin:2rem 0 .75rem; }
    .rt-list{ padding-left:1.2rem; line-height:1.9; margin-bottom:1rem; }
    .rt-list li{ margin-bottom:.35rem; }

    /* 한눈에 보는 단계 목록 */
    .rt-overview{ display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:.6rem .9rem; margin:1.5rem 0 0; padding:0; list-style:none; }
    .rt-overview li{ display:flex; gap:.6rem; align-items:flex-start; padding:.7rem .9rem; border:1px solid #e6e8eb; border-radius:12px; background:#fafbfd; font-size:.95rem; line-height:1.6; }
    .rt-overview b.rt-n{ flex:0 0 auto; width:1.7rem; height:1.7rem; border-radius:50%; background:#206bc4; color:#fff; font-size:.85rem; display:flex; align-items:center; justify-content:center; }
    @media (max-width: 767.98px){ .rt-overview{ grid-template-columns:minmax(0,1fr); } }

    .rt-result, .rt-tip, .rt-warn{ border-left:4px solid; border-radius:10px; padding:.9rem 1.1rem; margin:1.25rem 0; font-size:.97rem; line-height:1.8; }
    .rt-result{ border-color:#2fb344; background:#f1fbf3; }
    .rt-tip{ border-color:#f0b400; background:#fff9e6; }
    .rt-warn{ border-color:#e03131; background:#fff5f5; }
    .rt-result > b:first-child{ color:#1f8a35; }

    .code-block{ margin:1.1rem 0 1.4rem; border-radius:12px; overflow:hidden; background:#1e2330; }
    .code-block__title{ background:#2b3144; color:#b8c0d4; font-size:.82rem; font-weight:700; padding:.5rem 1rem; }
    .code-block__pre{ margin:0; padding:1.1rem 1.25rem; color:#e6e9f2; font-size:.88rem; line-height:1.75; overflow-x:auto; background:transparent; white-space:pre-wrap; overflow-wrap:anywhere; }
    .code-block__pre code{ color:inherit; background:transparent; padding:0; font-size:inherit; }

    .rt-demo{ border:2px dashed #cbd5e1; border-radius:14px; padding:1.25rem 1.4rem; background:#fafbfd; margin:1.25rem 0; }
    .rt-banner{ background:#fef3c7; border-radius:12px; padding:.8rem 1.1rem; font-weight:700; }

    /* 표: 글자·여백을 키우고 줄무늬로 행을 구분 */
    .rt-table{ margin:1rem 0 1.5rem; }
    .rt-table th{ font-size:.88rem; white-space:nowrap; }
    .rt-table td, .rt-table th{ vertical-align:top; font-size:.93rem; line-height:1.7; padding:.75rem .9rem; }
    .rt-table tbody tr:nth-child(even){ background:#fafbfd; }
    .rt-sec code{ font-size:.86rem; }

    /* 1. 한눈에 이해하기 */
    .rt-3{ display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:1rem; margin:1rem 0 .5rem; }
    .rt-3box{ border-radius:16px; padding:1.25rem 1.25rem 1.1rem; text-align:center; }
    .rt-3box.is-a{ background:#ecfaf6; } .rt-3box.is-b{ background:#fff0f5; } .rt-3box.is-c{ background:#eef5ff; }
    .rt-3box b{ display:block; font-size:1.1rem; margin:.4rem 0 .3rem; }
    .rt-3box p{ margin:0 0 .8rem; font-size:.95rem; line-height:1.7; color:#4b5563; }
    .rt-3no{ width:2.2rem; height:2.2rem; margin:0 auto; border-radius:50%; background:#206bc4; color:#fff; font-weight:800; display:flex; align-items:center; justify-content:center; }
    .rt-chip{ display:inline-block; background:#fff; border:1px solid #d9dee5; border-radius:999px; padding:.15rem .7rem; font-size:.8rem; font-weight:700; color:#374151; font-family:monospace; }
    @media (max-width: 767.98px){ .rt-3{ grid-template-columns:minmax(0,1fr); } }

    .rt-flow{ display:flex; flex-direction:column; align-items:stretch; max-width:640px; }
    .rt-fbox{ border-radius:12px; padding:.85rem 1.1rem; font-size:.97rem; line-height:1.7; border:1px solid; }
    .rt-fbox.is-admin{ background:#eef5ff; border-color:#bcd6f7; }
    .rt-fbox.is-server{ background:#ecfaf6; border-color:#b4e5d8; }
    .rt-fbox.is-app{ background:#fff0f5; border-color:#f6c2d5; }
    .rt-who{ display:inline-block; font-weight:800; font-size:.8rem; border-radius:6px; background:#fff; padding:.05rem .5rem; margin-right:.4rem; }
    .rt-farrow{ text-align:center; color:#8a94a6; font-size:.85rem; padding:.35rem 0; }

    .rt-code3{ display:flex; flex-direction:column; gap:.5rem; }
    .rt-code3head{ font-weight:700; margin-bottom:-.4rem; }

    .rt-qa{ display:flex; flex-direction:column; gap:.75rem; }
    .rt-qaitem{ border:1px solid #e6e8eb; border-radius:12px; padding:.9rem 1.1rem; line-height:1.8; background:#fafbfd; }

    /* 참고 자료(접기) */
    .rt-more{ border:1px solid #e6e8eb; border-radius:12px; padding:0 1.25rem; margin-top:.5rem; }
    .rt-more > summary{ cursor:pointer; font-weight:700; padding:1rem 0; list-style:none; color:#206bc4; }
    .rt-more > summary::-webkit-details-marker{ display:none; }
    .rt-more > summary::before{ content:'▶'; display:inline-block; margin-right:.5rem; font-size:.75rem; transition:transform .15s; }
    .rt-more[open] > summary::before{ transform:rotate(90deg); }
    .rt-more[open] > summary{ border-bottom:1px solid #e6e8eb; margin-bottom:.5rem; }
    .rt-more[open]{ padding-bottom:1rem; }
</style>

<div class="row g-3 mt-1">
    {{-- 목차 --}}
    <div class="col-lg-3 d-none d-lg-block">
        <div class="card rt-toc">
            <div class="card-body p-2">
                <div class="fw-bold px-2 py-1"><i class="ti ti-bolt me-1"></i> 목차</div>
                <a href="#s-big">1. 한눈에 이해하기</a>
                <a href="#s-flow">2. 실제 코드로 보는 순서</a>
                <a href="#s-setup">3. 셋팅 · 실행</a>
                <a href="#s-usage">4. 사용법</a>
                <a href="#s-code">5. 코드 구조</a>
                <a href="#s-map">6. 채널·이벤트 지도</a>
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <div class="d-flex flex-column gap-4">

            {{-- 1. 한눈에 이해하기 --}}
            <div class="card rt-sec" id="s-big">
                <div class="card-body">
                    <h2><i class="ti ti-bulb text-yellow me-1"></i> 1. 한눈에 이해하기</h2>
                    <p class="rt-lead">식당의 <b>호출벨</b>과 같아요. 벨은 "음식 나왔어요!"만 알려주고, 음식은 내가 카운터에 가서 받아와요.</p>

                    <div class="rt-3">
                        <div class="rt-3box is-a">
                            <div class="rt-3no">1</div>
                            <b>서버가 벨을 울려요</b>
                            <p>"뭔가 바뀌었어!"<br>내용은 없고 신호만 가요.</p>
                            <span class="rt-chip">broadcast(...)</span>
                        </div>
                        <div class="rt-3box is-b">
                            <div class="rt-3no">2</div>
                            <b>화면이 벨 소리를 들어요</b>
                            <p>이름이 맞는 신호가 오면<br>미리 적어 둔 일을 해요.</p>
                            <span class="rt-chip">useRealtimeEvent(...)</span>
                        </div>
                        <div class="rt-3box is-c">
                            <div class="rt-3no">3</div>
                            <b>서버에 데이터를 다시 요청해요</b>
                            <p>지금 화면의 주소(예: /home)를<br>서버에 다시 요청해서 새 값으로 바꿔요.</p>
                            <span class="rt-chip">requestReload(...)</span>
                        </div>
                    </div>

                    <div class="rt-sub">우리 프로젝트 실제 예 — 관리자가 [로테이션 진행]을 누르면</div>
                    <div class="rt-flow">
                        <div class="rt-fbox is-admin"><span class="rt-who">관리자</span> [로테이션 진행] 클릭</div>
                        <div class="rt-farrow">▼</div>
                        <div class="rt-fbox is-server"><span class="rt-who">서버</span> 현재 턴을 +1 저장하고, 벨을 울림 <span class="rt-chip">RotationUpdated</span></div>
                        <div class="rt-farrow">▼ 신호만 전달 (Reverb)</div>
                        <div class="rt-fbox is-app"><span class="rt-who">참가자 홈 화면</span> 벨 소리를 듣고 "홈 데이터 다시 줘!" 요청 <span class="rt-chip">/home 다시 호출</span></div>
                        <div class="rt-farrow">▼ 서버가 새 데이터 응답 (Inertia)</div>
                        <div class="rt-fbox is-app"><span class="rt-who">참가자 홈 화면</span> 새 턴의 내 테이블·상대로 바뀜 (새로고침 없음)</div>
                    </div>

                    <div class="rt-sub">코드로 쓰면 딱 3곳이에요</div>
                    <div class="rt-code3">
                        <div class="rt-code3item">
                            <div class="rt-code3head"><span class="badge bg-green-lt">서버</span> 벨 울리기 <span class="text-muted small">— SeatingService</span></div>
                            <x-code-block>@verbatim
broadcast(new RotationUpdated($eventId));
@endverbatim</x-code-block>
                        </div>
                        <div class="rt-code3item">
                            <div class="rt-code3head"><span class="badge bg-pink-lt">화면</span> 벨 듣고 서버에 다시 요청하기 <span class="text-muted small">— Home.jsx</span></div>
                            <x-code-block>@verbatim
useRealtimeEvent('rotation.updated', () => {
    requestReload(['rotations', 'eventStatus']);
});
@endverbatim</x-code-block>
                        </div>
                        <div class="rt-code3item">
                            <div class="rt-code3head"><span class="badge bg-green-lt">서버</span> 새 값 내려주기 <span class="text-muted small">— MemberPageController::home() (원래 있던 코드)</span></div>
                            <x-code-block>@verbatim
return Inertia::render('Home', [
    'rotations'   => $rotations,
    'eventStatus' => $eventStatus,
]);
@endverbatim</x-code-block>
                        </div>
                    </div>

                    <div class="rt-sub">헷갈리기 쉬운 것 4가지</div>
                    <p>여기서 "다시 요청"은 <b>지금 보고 있는 화면의 주소(예: <code>/home</code>)를 서버에 한 번 더 GET 으로 요청해서, 최신 값(props)을 받아오는 것</b>이에요. 코드로는 <code>requestReload()</code> 예요.</p>
                    <div class="rt-qa">
                        <div class="rt-qaitem"><b>Q. 다시 요청하면 서버에서 뭐가 실행돼요?</b><br>그 주소의 컨트롤러(<code>/home</code> 이면 <code>home()</code>)가 다시 실행되고, 마지막의 <code>Inertia::render</code> 가 만든 값이 새로 내려와요.</div>
                        <div class="rt-qaitem"><b>Q. 값을 전부 다시 받아요?</b><br>이름을 적은 것만 받아요. <code>requestReload(['rotations'])</code> 이면 <code>rotations</code> 만 새로 받고, 이름을 안 적으면 그 화면의 값 전부를 받아요.</div>
                        <div class="rt-qaitem"><b>Q. 신호가 오면 서버에 자동으로 다시 요청해요?</b><br>아니요. 신호가 오면 <b>등록해 둔 함수가 실행</b>될 뿐이에요. 서버에 다시 요청하는 건 그 함수 안에 <code>requestReload()</code> 를 <b>직접 써 놨을 때만</b> 일어나요.</div>
                        <div class="rt-qaitem">
                            <b>Q. 신호가 오면 꼭 서버에 다시 요청해야 해요?</b><br>
                            아니요. 신호에 <b>화면에 필요한 값이 같이 실려 오면</b>, 서버에 요청하지 않고 그 값으로 화면만 바꿀 수 있어요.<br>
                            예) 관리자가 답장하면 신호에 <code>{ id: 7, reply_body: "네 확인했어요" }</code> 가 같이 와요. <code>Requests.jsx</code> 는 이 값을 바로 목록에 끼워 넣어 답장을 즉시 보여줘요. (그 뒤 "읽음 처리"를 서버 기준으로 맞추려고 <code>requestReload()</code> 도 같이 호출해요.)<br>
                            반대로 <code>rotation.updated</code> 신호에는 값이 없어서(<code>eventId</code> 뿐), 새 좌석을 알려면 서버에 다시 요청해야 해요.
                        </div>
                    </div>

                    <div class="rt-sub">Inertia 와 Reverb, 뭐가 달라요?</div>
                    <div class="table-responsive">
                        <table class="table table-sm rt-table">
                            <thead><tr><th style="width:120px"></th><th>Inertia</th><th>Reverb</th></tr></thead>
                            <tbody>
                                <tr><td><b>역할</b></td><td>화면이 서버에서 <b>데이터를 가져오는</b> 통로</td><td>서버가 화면에 <b>신호를 먼저 보내는</b> 통로</td></tr>
                                <tr><td><b>시작</b></td><td>화면이 요청</td><td>서버가 전송</td></tr>
                                <tr><td><b>비유</b></td><td>내가 카운터에 가서 음식 받기</td><td>호출벨 울리기</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- 2. 실제 코드로 보는 순서 --}}
            <div class="card rt-sec" id="s-flow">
                <div class="card-body">
                    <h2><i class="ti ti-route text-blue me-1"></i> 2. 실제 코드로 보는 순서</h2>
                    <p class="rt-lead">이미 있는 코드로, 위의 3단계가 어떻게 이어지는지 하나씩 따라가 봐요.</p>

                    <div class="rt-sub">실제 코드로 보는 순서 — 참가자 홈(<code>/home</code>)이 로테이션 진행에 맞춰 바뀌는 과정</div>
                    <p>
                        참가자가 <code>/home</code> 에서 "내 테이블 / 이번 턴 상대"를 보고 있고, 관리자가 <b>[로테이션 진행]</b> 을 누르는 상황이에요.
                        아래는 모두 <b>이미 있는 코드</b>이고, 번호 순서대로 일어나요.
                    </p>

                    <div class="rt-step" style="border-top:0; margin-top:1.25rem; padding-top:0; font-size:1.05rem;"><span class="rt-no">1</span> 참가자가 <code>/home</code> 을 연다 (Inertia)</div>
                    <p><code>routes/web.php</code> 의 <code>/home</code> 이 <code>MemberPageController::home()</code> 을 실행하고, 이 메서드가 <b>props 를 만들어 React 페이지로 넘겨요.</b></p>
                    <x-code-block title="app/Http/Controllers/MemberPageController.php  — home()">@verbatim
// 이 행사의 테이블/좌석/현재 턴(current_round)을 DB 에서 읽어서 계산한 뒤
return Inertia::render('Home', [          // → resources/js/Pages/Home.jsx
    'rotations'       => $rotations,      // "몇 턴에 어느 테이블에서 누구를 만나는지"
    'eventStatus'     => $eventStatus,    // P / S / V / X
    'matchSelectable' => $event !== null && $event->isMatchSelectable(),
    'myVotedIds'      => $myVotedIds,
    ...
]);
@endverbatim</x-code-block>
                    <p>
                        <code>home()</code> 은 <code>Home.jsx</code> 를 직접 그리지 않아요. <b>페이지 이름 <code>'Home'</code> 과 props 만 넘기고</b>,
                        그 이름으로 파일을 찾아 그리는 곳은 <code>resources/js/app.jsx</code> 예요.
                    </p>
                    <x-code-block title="resources/js/app.jsx">@verbatim
createInertiaApp({
    resolve: async (name) => {                            // name = 서버가 넘긴 'Home'
        const module = await resolvePageComponent(
            `./Pages/${name}.jsx`,                        // → ./Pages/Home.jsx
            import.meta.glob('./Pages/**/*.jsx'),         // Pages 폴더의 모든 jsx 파일 목록
        );
        ...
        return module;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);        // 찾은 파일을 그리고, 서버가 넘긴 props 를 넣어 줌
    },
});
@endverbatim</x-code-block>
                    <div class="table-responsive">
                        <table class="table table-sm rt-table">
                            <thead><tr><th>서버 <code>Inertia::render('...')</code></th><th>그려지는 파일</th></tr></thead>
                            <tbody>
                                <tr><td><code>'Home'</code></td><td><code>resources/js/Pages/Home.jsx</code></td></tr>
                                <tr><td><code>'Votes'</code></td><td><code>resources/js/Pages/Votes.jsx</code></td></tr>
                                <tr><td><code>'Auth/Login'</code></td><td><code>resources/js/Pages/Auth/Login.jsx</code></td></tr>
                            </tbody>
                        </table>
                    </div>
                    <ul class="rt-list">
                        <li><b>처음 열 때</b>: 서버가 <code>resources/views/app.blade.php</code> 에 페이지 이름과 props 를 담아 HTML 로 보내요. (<code>@@inertia</code> 자리)</li>
                        <li><b>그 이후 요청</b>(<code>router.reload()</code> 등): 페이지 이름 + props 가 JSON 으로만 와요. <code>Home.jsx</code> 는 이미 로드되어 있으니 새 props 만 끼워 넣고 다시 그려요.</li>
                    </ul>
                    <p>이 시점에 <code>Home.jsx</code> 는 아래 코드를 만나는데, <b>"이 이벤트가 오면 이 함수를 실행해"라고 등록만</b> 해요. 아직 실행되지 않아요.</p>
                    <x-code-block title="resources/js/Pages/Home.jsx  (약 505행)">@verbatim
useRealtimeEvent('rotation.updated', () => {
    requestReload(['rotations', 'eventStatus', 'matchSelectable', 'myVotedIds', 'canSendMessage', 'sendLimit', 'after', ...]);
});
@endverbatim</x-code-block>

                    <div class="rt-step" style="border-top:0; margin-top:1.75rem; padding-top:0; font-size:1.05rem;"><span class="rt-no">2</span> 관리자가 [로테이션 진행] 클릭 (일반 HTTP)</div>
                    <p>관리자 화면(<code>seating.blade.php</code>)이 <code>POST /admin/.../rotate</code> 를 보내요. 서버는 <code>SeatingController::seatingRotate()</code> → <code>SeatingService::rotateProgress()</code> 로 이어져요.</p>
                    <x-code-block title="app/Services/Rotation/SeatingService.php  — rotateProgress()">@verbatim
$event->current_round = $next;                       // 현재 턴 +1  (이게 "진짜 일": DB 저장)
$event->status        = EventRound::STATUS_STARTED;
$event->save();

// 참가자 홈을 실시간으로 갱신(새 턴 반영). 와인파티·1:1 공통.
broadcast(new \App\Events\RotationUpdated($eventId));   // ← 저장이 끝난 뒤에 신호를 던진다
@endverbatim</x-code-block>

                    <div class="rt-step" style="border-top:0; margin-top:1.75rem; padding-top:0; font-size:1.05rem;"><span class="rt-no">3</span> Reverb 가 신호만 전달 (WebSocket)</div>
                    <p>
                        <code>RotationUpdated</code> 이벤트는 <code>eventId</code> 만 들고 있어요. 새 좌석 정보는 <b>담겨 있지 않아요.</b>
                        Reverb 는 <code>event-rotation.{eventId}</code> 방을 구독 중인 참가자 브라우저들에게 <code>rotation.updated</code> 라는 이름으로 이 신호를 전달해요.
                    </p>

                    <div class="rt-step" style="border-top:0; margin-top:1.75rem; padding-top:0; font-size:1.05rem;"><span class="rt-no">4</span> 브라우저가 신호를 받아 등록해 둔 함수를 실행 (Echo)</div>
                    <p><code>AppLayout.jsx</code> 가 구독해 둔 방에서 신호가 오면 <code>realtime.js</code> 가 받아서, 1번에서 <code>Home.jsx</code> 가 등록해 둔 함수를 <b>이때 처음 실행</b>해요.</p>
                    <x-code-block title="흐름">@verbatim
Reverb 신호 'rotation.updated'
  → realtime.js 의 emit('rotation.updated')
  → Home.jsx 에 등록해 둔 함수 실행      ← 여기서 비로소 실행됨
@endverbatim</x-code-block>

                    <div class="rt-step" style="border-top:0; margin-top:1.75rem; padding-top:0; font-size:1.05rem;"><span class="rt-no">5</span> 함수 안의 <code>requestReload()</code> 가 서버에 다시 요청 (Inertia)</div>
                    <p>
                        <b>다시 요청하는 건 자동이 아니에요.</b> 4번에서 실행된 함수 안에 <code>requestReload([...])</code> 라고 <b>써 놨기 때문에</b> 요청이 나가요.
                        (함수 안이 비어 있거나 <code>setState</code> 만 있으면 서버에 요청하지 않아요.)
                    </p>
                    <x-code-block title="requestReload 가 내부에서 하는 일 (realtime.js)">@verbatim
requestReload(['rotations', 'eventStatus', ...])
  → router.reload({ only: ['rotations', 'eventStatus', ...] })   // 이 props 들만 다시 달라는 HTTP 요청
@endverbatim</x-code-block>

                    <div class="rt-step" style="border-top:0; margin-top:1.75rem; padding-top:0; font-size:1.05rem;"><span class="rt-no">6</span> 서버가 <code>home()</code> 을 다시 실행 (Inertia)</div>
                    <p>
                        <code>router.reload()</code> 도 평범한 HTTP 요청이라, 서버는 1번과 <b>같은 <code>home()</code> 코드를 다시 한 번</b> 실행해요.
                        이번에는 DB 의 <code>current_round</code> 가 올라가 있어서, 계산 결과(<code>rotations</code>)가 새 턴 기준으로 달라져요.
                        <code>only</code> 로 요청한 props 만 응답에 담겨요.
                    </p>

                    <div class="rt-step" style="border-top:0; margin-top:1.75rem; padding-top:0; font-size:1.05rem;"><span class="rt-no">7</span> 새 props 로 화면이 다시 그려짐 (React)</div>
                    <p>Inertia 가 새 값을 <code>Home.jsx</code> 에 넣어 주고, React 가 바뀐 부분만 다시 그려요. 참가자는 새로고침 없이 <b>새 턴의 내 테이블과 상대</b>를 봐요.</p>

                    <x-code-block title="한 장 요약">@verbatim
[관리자] POST /rotate
   └ SeatingService::rotateProgress()   current_round + 1 저장 → broadcast(new RotationUpdated)
                                                  │  Reverb (신호만)
                                                  ▼
[참가자 브라우저] realtime.js → Home.jsx 의 useRealtimeEvent('rotation.updated', ...)
   └ requestReload([...])  →  router.reload({ only: [...] })   (HTTP)
                                                  │
                                                  ▼
[서버] MemberPageController::home()  다시 실행 → Inertia::render('Home', 새 props)
                                                  │
                                                  ▼
[참가자 화면] 새 턴의 테이블/상대로 갱신
@endverbatim</x-code-block>

                    <div class="rt-result">
                        <b>정리</b> —
                        <code>Inertia::render</code>(<code>home()</code>)는 요청이 올 때마다 실행되는 <b>서버 코드</b>일 뿐이고,
                        <code>useRealtimeEvent</code> 는 <b>신호가 왔을 때 실행할 함수를 등록</b>할 뿐이에요.
                        둘을 이어 주는 것은 그 함수 안에 직접 쓴 <code>requestReload()</code> 한 줄이에요.
                    </div>

                    <div class="rt-sub">용어</div>
                    <div class="table-responsive">
                        <table class="table table-sm rt-table">
                            <thead><tr><th style="width:150px">용어</th><th>뜻</th><th style="width:240px">이 프로젝트에서</th></tr></thead>
                            <tbody>
                                <tr><td><b>Reverb</b></td><td>Laravel 공식 WebSocket 서버 (별도 프로세스)</td><td><code>php artisan reverb:start</code></td></tr>
                                <tr><td><b>Echo</b></td><td>브라우저용 WebSocket 클라이언트 라이브러리</td><td><code>resources/js/echo.js</code></td></tr>
                                <tr><td><b>채널</b></td><td>이벤트가 오가는 "방" 이름</td><td><code>chat.5</code>, <code>event-rotation.3</code></td></tr>
                                <tr><td><b>Private 채널</b></td><td>입장 자격 검사가 있는 방</td><td><code>routes/channels.php</code> 에 규칙 정의</td></tr>
                                <tr><td><b>Public 채널</b></td><td>누구나 들어올 수 있는 방</td><td>공개 게임, 관리자 알림</td></tr>
                                <tr><td><b>이벤트</b></td><td>"어느 방에 / 무슨 이름으로 / 무슨 데이터를" 담은 PHP 클래스</td><td><code>app/Events/*.php</code></td></tr>
                                <tr><td><b>Inertia</b></td><td>Laravel 이 React 페이지에 props 를 바로 내려주는 연결 도구</td><td><code>Inertia::render('Home', [...])</code></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- 3. 셋팅 · 실행 --}}
            <div class="card rt-sec" id="s-setup">
                <div class="card-body">
                    <h2><i class="ti ti-settings text-blue me-1"></i> 3. 셋팅 · 실행</h2>
                    <p class="rt-lead">이 프로젝트는 이미 셋팅되어 있어요. 아래 명령어로 켜기만 하면 돼요.</p>

                    <div class="rt-sub">실행</div>
                    <x-code-block title="터미널">@verbatim
docker compose up -d                    # Reverb 컨테이너까지 같이 실행됨
docker compose exec php npm run dev     # 프론트 실행 (별도 터미널에 켜 두기)
@endverbatim</x-code-block>
                    <p>로컬 접속: 관리자 <code>/admin/login</code>, 참가자 <code>/</code></p>

                    <div class="rt-sub">.env 에 필요한 값</div>
                    <div class="table-responsive">
                        <table class="table table-sm rt-table">
                            <thead><tr><th style="width:110px">구분</th><th>키</th><th>설명</th></tr></thead>
                            <tbody>
                                <tr><td>서버</td><td><code>BROADCAST_CONNECTION=reverb</code></td><td>방송에 Reverb 를 사용</td></tr>
                                <tr><td>서버</td><td><code>REVERB_APP_ID</code>, <code>REVERB_APP_KEY</code>, <code>REVERB_APP_SECRET</code>, <code>REVERB_HOST</code>, <code>REVERB_PORT</code>, <code>REVERB_SCHEME</code></td><td>PHP 가 Reverb 로 신호를 보낼 때 사용</td></tr>
                                <tr><td>브라우저</td><td><code>VITE_REVERB_APP_KEY</code>, <code>VITE_REVERB_HOST</code>, <code>VITE_REVERB_PORT</code>, <code>VITE_REVERB_SCHEME</code></td><td>화면이 Reverb 에 접속할 때 사용. <b>바꾸면 <code>npm run build</code> 다시 필요</b></td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="rt-tip"><code>REVERB_APP_KEY</code> 와 <code>VITE_REVERB_APP_KEY</code> 는 <b>같은 값</b>이어야 해요.</div>

                    <div class="rt-sub">새 프로젝트에 처음 붙일 때</div>
                    <x-code-block title="터미널">@verbatim
php artisan install:broadcasting     # Reverb · Echo 설치와 .env 키 생성까지 자동
php artisan reverb:start             # Reverb 서버 실행
@endverbatim</x-code-block>
                </div>
            </div>

            {{-- 4. 사용법 --}}
            <div class="card rt-sec" id="s-usage">
                <div class="card-body">
                    <h2><i class="ti ti-player-play text-green me-1"></i> 4. 사용법 — 새 실시간 기능 추가하기</h2>
                    <p class="rt-lead">
                        한 명이 공지를 보내면 같은 행사 사람들 화면에 노란 배너가 <b>새로고침 없이</b> 바로 뜨는 기능을 만들어요.
                        (<code>NoticePosted</code> 는 연습용 이름이에요. 실제 기능은 이름만 바꿔 같은 순서로 하면 돼요.)
                    </p>

                    <div class="rt-demo">
                        <div class="text-muted small mb-2">완성 모습</div>
                        <div class="rt-banner mb-2">📢 7시 30분에 2차 이동합니다!</div>
                        <div class="small text-muted">↑ 다른 사람이 [공지 보내기]를 누르면 내 화면에 이 배너가 나타나요.</div>
                    </div>

                    <div class="rt-sub">전체 순서</div>
                    <ul class="rt-overview">
                        <li><b class="rt-n">1</b><span>이벤트 클래스 만들기 <span class="text-muted">· 서버</span></span></li>
                        <li><b class="rt-n">2</b><span>프론트에 이벤트 이름 등록 <span class="text-muted">· realtime.js</span></span></li>
                        <li><b class="rt-n">3</b><span>화면에서 받아 보여주기 <span class="text-muted">· Home.jsx</span></span></li>
                        <li><b class="rt-n">4</b><span>터미널로 신호 쏴서 첫 성공 확인</span></li>
                        <li><b class="rt-n">5</b><span>버튼 → HTTP → 방송 (진짜 기능처럼)</span></li>
                        <li><b class="rt-n">6</b><span>(방이 새로 필요할 때) 채널 규칙 추가</span></li>
                    </ul>

                    {{-- Step 1 --}}
                    <div class="rt-step"><span class="rt-no">1</span> 이벤트 클래스 만들기 <span class="badge bg-green-lt">서버</span></div>
                    <p>"무엇을 어디로 보낼지" 를 정하는 편지 봉투예요. 로직은 넣지 않아요.</p>
                    <x-code-block title="터미널">@verbatim
docker compose exec php php artisan make:event NoticePosted
@endverbatim</x-code-block>
                    <x-code-block title="app/Events/NoticePosted.php">@verbatim
&lt;?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * 같은 행사 참가자 화면에 공지 배너를 띄운다.
 */
class NoticePosted implements ShouldBroadcastNow   // Now = 큐를 거치지 않고 즉시 전송
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public int $eventId,
        public string $title,
    ) {
    }

    /** ① 어느 방으로? → 행사 참가자 방 (channels.php 에 이미 규칙이 있음) */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('event-rotation.' . $this->eventId)];
    }

    /** ② 프론트가 들을 이벤트 이름 */
    public function broadcastAs(): string
    {
        return 'notice.posted';
    }

    /** ③ 같이 보낼 데이터 */
    public function broadcastWith(): array
    {
        return ['title' => $this->title];
    }
}
@endverbatim</x-code-block>
                    <p>이 단계에서 정한 3가지를 프론트가 그대로 맞춰야 해요.</p>
                    <div class="table-responsive">
                        <table class="table table-sm rt-table">
                            <thead><tr><th>서버에서 정한 것</th><th>프론트에서 맞출 곳</th></tr></thead>
                            <tbody>
                                <tr><td>방 <code>event-rotation.{eventId}</code></td><td><code>realtime.js</code> 가 이미 구독 중 (새 방을 만들 때만 6번 참고)</td></tr>
                                <tr><td>이름 <code>notice.posted</code></td><td><code>realtime.js</code> 배열 + <code>useRealtimeEvent('notice.posted', ...)</code></td></tr>
                                <tr><td>데이터 <code>['title' =&gt; ...]</code></td><td>핸들러의 <code>({ title })</code></td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="rt-result"><b>결과</b> — 아직 화면 변화 없음. (파일만 생김)</div>

                    {{-- Step 2 --}}
                    <div class="rt-step"><span class="rt-no">2</span> 프론트가 이 이벤트를 듣도록 등록 <span class="badge bg-pink-lt">프론트</span></div>
                    <x-code-block title="resources/js/realtime.js">@verbatim
// 변경 전
const EVENT_ROTATION_EVENTS = ['rotation.updated', 'event.voting.opened', 'event.closed'];

// 변경 후
const EVENT_ROTATION_EVENTS = ['rotation.updated', 'event.voting.opened', 'event.closed', 'notice.posted'];
@endverbatim</x-code-block>
                    <p>이 한 줄이 <code>echo.private('event-rotation.{id}').listen('.notice.posted', ...)</code> 를 대신 만들어 줘요. (이름 앞의 <code>.</code> 은 코드가 알아서 붙임)</p>
                    <div class="rt-result"><b>결과</b> — 화면 변화 없음. 대신 브라우저가 이 이벤트를 받을 준비를 마쳤어요.</div>

                    {{-- Step 3 --}}
                    <div class="rt-step"><span class="rt-no">3</span> 화면에서 받아서 보여주기 <span class="badge bg-pink-lt">프론트</span></div>
                    <p>받는 방법은 2가지예요. 필요한 쪽을 쓰세요.</p>

                    <x-code-block title="A. 신호에 실려 온 값으로 바로 화면 바꾸기 (서버 재호출 없음) — Home.jsx">@verbatim
const [notice, setNotice] = useState(null);
useRealtimeEvent('notice.posted', ({ title }) => setNotice(title));

// return 안, 보이고 싶은 위치
{notice && (
    <div className="m-4 rounded-xl bg-yellow-100 p-3 text-sm font-bold">
        📢 {notice}
    </div>
)}
@endverbatim</x-code-block>

                    <x-code-block title="B. 서버에 다시 요청해서 props 로 받기 (이 프로젝트에서 많이 쓰는 방식)">@verbatim
// Home.jsx
useRealtimeEvent('notice.posted', () => requestReload(['notice']));   // 현재 주소를 다시 GET, notice 만 새로 받음

// MemberPageController::home()
return Inertia::render('Home', [
    // ... 기존 props ...
    'notice' => fn () => $this->latestNotice($event),   // 예시 이름. 최신 공지를 돌려주는 코드
]);
@endverbatim</x-code-block>

                    <div class="table-responsive">
                        <table class="table table-sm rt-table">
                            <thead><tr><th style="width:230px">방식</th><th>장점</th><th>언제 쓰나</th></tr></thead>
                            <tbody>
                                <tr><td><b>A. 신호에 값을 담아 보냄</b></td><td>서버 왕복이 없어 빠름</td><td>작은 데이터, 즉시 반영 (메시지 한 건 추가 등)</td></tr>
                                <tr><td><b>B. 신호만 보내고, 화면이 서버에 다시 요청</b></td><td>화면 계산 로직이 서버 한 곳에만 있음</td><td>좌석·매칭처럼 서버가 계산한 데이터</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="rt-result"><b>결과</b> — 아직 변화 없음. (공지가 오면 배너가 뜰 준비 완료)</div>

                    {{-- Step 4 --}}
                    <div class="rt-step"><span class="rt-no">4</span> 터미널에서 신호 한 번 쏴보기 <span class="badge bg-green-lt">첫 성공 확인</span></div>
                    <p>참가자로 로그인해 <code>/home</code> 을 열어 둔 채로 실행하세요. (<code>1</code> 은 그 참가자의 행사 id. 다르면 그 값으로)</p>
                    <x-code-block title="터미널">@verbatim
docker compose exec php php artisan tinker --execute 'broadcast(new App\Events\NoticePosted(1, "7시 30분에 2차 이동합니다!"));'
@endverbatim</x-code-block>
                    <div class="rt-result"><b>결과</b> — 열어 둔 <code>/home</code> 위에 <b>노란 배너 "📢 7시 30분에 2차 이동합니다!"</b> 가 새로고침 없이 나타나요.</div>
                    <p>개발자도구 → Network → WS → Messages 에서 실제로 오간 내용을 볼 수 있어요. (채널 이름 앞의 <code>private-</code> 은 정상)</p>
                    <x-code-block title="WebSocket Messages">@verbatim
← {"event":"pusher_internal:subscription_succeeded","channel":"private-event-rotation.1"}   // 방 입장 성공
← {"event":"notice.posted","channel":"private-event-rotation.1","data":"{\"title\":\"7시 30분에 2차 이동합니다!\"}"}   // 공지 도착
@endverbatim</x-code-block>

                    {{-- Step 5 --}}
                    <div class="rt-step"><span class="rt-no">5</span> 진짜 기능처럼: 버튼 → HTTP 요청 → 서버가 방송</div>
                    <p>실제로는 사용자가 버튼을 누르면 <b>일반 HTTP 요청</b>이 서버로 가고, 서버가 저장한 뒤 방송해요.</p>
                    <x-code-block title="routes/web.php  (auth:web 그룹 안)">@verbatim
Route::post('/notice-test', [MemberPageController::class, 'postNotice'])->name('notice.test');
@endverbatim</x-code-block>
                    <x-code-block title="app/Http/Controllers/MemberPageController.php">@verbatim
public function postNotice(Request $request): RedirectResponse
{
    $validated = $request->validate([
        'title' => 'required|string|max:100',
    ]);

    // 1) 보통은 여기서 DB 저장 등 "진짜 일"을 한다.
    // 2) 저장이 끝난 뒤에 방송한다.
    broadcast(new NoticePosted(auth('web')->user()->event_id, $validated['title']));

    return back()->with('success', '공지를 보냈어요.');
}
@endverbatim</x-code-block>
                    <x-code-block title="resources/js/Pages/Home.jsx">@verbatim
import { router } from '@inertiajs/react';

const [draft, setDraft] = useState('');
const sendNotice = () => router.post('/notice-test', { title: draft }, { preserveScroll: true });

<input value={draft} onChange={(e) => setDraft(e.target.value)} />
<button onClick={sendNotice}>공지 보내기</button>
@endverbatim</x-code-block>
                    <div class="rt-result">
                        <b>결과</b> — 브라우저 2개(일반 창 + 시크릿 창)에 같은 행사 참가자로 로그인해서 테스트하세요.
                        <pre class="mb-0 mt-2" style="white-space:pre-wrap">창 A: 입력 "점심 먹고 오세요" → [공지 보내기]
   │ POST /notice-test (HTTP)
   ▼
Laravel: 검증 → broadcast(NoticePosted) → Reverb → event-rotation.1 구독자 전원
   ▼
창 A, 창 B 모두: 노란 배너 "📢 점심 먹고 오세요" 즉시 표시</pre>
                    </div>
                    <ul class="rt-list">
                        <li><b>보낸 사람 본인 화면에도 배너가 떠요.</b> (본인 제외 <code>toOthers()</code> 는 이 프로젝트에서 쓰지 않아요)</li>
                        <li>다른 행사 참가자는 <code>channels.php</code> 규칙에서 거절되어 받지 못해요.</li>
                    </ul>

                    {{-- Step 6 --}}
                    <div class="rt-step"><span class="rt-no">6</span> 방(채널)을 새로 만들 때만 <span class="badge bg-green-lt">서버</span></div>
                    <p>이미 있는 방(<code>chat.{memberId}</code>, <code>event-rotation.{eventId}</code>)을 쓰면 필요 없어요. 새 private 방이 필요하면 <code>routes/channels.php</code> 에 "누가 들어올 수 있는지" 규칙을 추가해요.</p>
                    <x-code-block title="routes/channels.php">@verbatim
Broadcast::channel('event-rotation.{eventId}', function (Member $member, int $eventId) {
    return (int) $member->event_id === $eventId;     // true 면 입장 허용
}, ['guards' => ['web']]);
@endverbatim</x-code-block>
                </div>
            </div>

            {{-- 5. 코드 구조 --}}
            <div class="card rt-sec" id="s-code">
                <div class="card-body">
                    <h2><i class="ti ti-code text-purple me-1"></i> 5. 현재 프로젝트 코드 구조</h2>
                    <p class="rt-lead">사용법에서 건드린 곳이 실제 코드에서 어떻게 생겼는지 보여줘요.</p>

                    <div class="rt-sub">서버 ① 채널 입장 규칙 — <code>routes/channels.php</code></div>
                    <p>private 채널은 구독할 때마다 Laravel 이 "이 사람 들어와도 돼?" 를 검사해요. <code>true</code> 를 돌려주면 입장 허용이에요.</p>
                    <x-code-block title="routes/channels.php">@verbatim
// 본인만 자기 방(chat.{id})에 들어올 수 있다
Broadcast::channel('chat.{memberId}', function (Member $member, int $memberId) {
    return (int) $member->id === $memberId;
}, ['guards' => ['web']]);

// 같은 행사 회원만
Broadcast::channel('event-rotation.{eventId}', function (Member $member, int $eventId) {
    return (int) $member->event_id === $eventId;
}, ['guards' => ['web']]);

// 같은 행사 && 지금 그 테이블에 앉아 있는 회원만 (게임용)
Broadcast::channel('table-poll.{eventId}.{tableNo}', function (Member $member, int $eventId, int $tableNo) {
    return (int) $member->event_id === $eventId
        && $member->currentTableNo() === $tableNo;
}, ['guards' => ['web']]);
@endverbatim</x-code-block>

                    <div class="rt-sub">서버 ② 이벤트 던지기 — 컨트롤러/서비스</div>
                    <x-code-block title="MemberPageController (메시지 전송)">@verbatim
// 저장이 끝난 뒤에 던진다
broadcast(new MessageSent($message));
@endverbatim</x-code-block>
                    <p>이 프로젝트는 <code>event()</code> 가 아니라 <code>broadcast(new ...)</code> 헬퍼를 써요. (<code>RotationService</code>, <code>SeatingService</code>, <code>AfterService</code> 도 동일)</p>

                    <div class="rt-sub">서버 ③ 화면 데이터 내려주기 — Inertia</div>
                    <x-code-block title="MemberPageController">@verbatim
return Inertia::render('Home', [         // resources/js/Pages/Home.jsx 로 연결
    'rotations'   => $rotations,         // 이 값들이 React 컴포넌트의 props 가 됨
    'eventStatus' => $eventStatus,
    'myVotedIds'  => $myVotedIds,
]);
@endverbatim</x-code-block>
                    <p>모든 페이지 공통 값(로그인 정보, 안읽음 수 등)은 <code>app/Http/Middleware/HandleInertiaRequests.php</code> 의 <code>share()</code> 에서 내려줘요.</p>

                    <div class="rt-sub">프론트 ① 연결 설정 — <code>resources/js/echo.js</code></div>
                    <x-code-block title="echo.js">@verbatim
const echo = new Echo({
    broadcaster: 'reverb',
    key:      import.meta.env.VITE_REVERB_APP_KEY,
    wsHost:   import.meta.env.VITE_REVERB_HOST,
    wsPort:   import.meta.env.VITE_REVERB_PORT ?? 80,
    wssPort:  import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    auth: { headers: { 'X-CSRF-TOKEN': /* meta 태그의 CSRF 토큰 */ } },   // private 채널 인증용
});
export default echo;
@endverbatim</x-code-block>

                    <div class="rt-sub">프론트 ② 구독은 딱 한 곳 — <code>realtime.js</code> + <code>AppLayout.jsx</code></div>
                    <x-code-block title="Layouts/AppLayout.jsx">@verbatim
useRealtimeConnection(auth?.user?.id ?? null, eventId);   // 로그인 후 모든 화면을 감싸는 레이아웃에서 한 번만
@endverbatim</x-code-block>
                    <x-code-block title="realtime.js (요약)">@verbatim
const CHAT_EVENTS           = ['message.sent', 'message.read', 'request.read', 'request.replied'];
const EVENT_ROTATION_EVENTS = ['rotation.updated', 'event.voting.opened', 'event.closed'];

const channel = echo.private(`chat.${memberId}`);              // 내 개인 방
CHAT_EVENTS.forEach((ev) => channel.listen(`.${ev}`, (payload) => emit(ev, payload)));

const channel2 = echo.private(`event-rotation.${eventId}`);    // 행사 방
EVENT_ROTATION_EVENTS.forEach((ev) => channel2.listen(`.${ev}`, (payload) => emit(ev, payload)));
@endverbatim</x-code-block>
                    <ul class="rt-list">
                        <li><code>listen('.message.sent')</code> 의 <b>맨 앞 점(.)</b> 은 PHP <code>broadcastAs()</code> 이름을 그대로 쓴다는 뜻이에요. 빼면 안 들려요.</li>
                        <li>받은 신호는 <code>emit()</code> 이 "그 이벤트에 관심 있는 화면"에게 나눠줘요.</li>
                        <li>한 곳에서만 구독해서, 화면 하나가 채널을 끊어 다른 화면이 못 듣는 문제를 막았어요.</li>
                    </ul>

                    <div class="rt-sub">프론트 ③ 각 화면은 이벤트만 받는다 — <code>useRealtimeEvent</code></div>
                    <x-code-block title="A. payload 로 state 직접 갱신 (Pages/Chats.jsx)">@verbatim
useRealtimeEvent('message.sent', (message) => {
    setMessages((prev) => [{ ...message, is_read: false }, ...prev]);   // 받은 메시지를 맨 위에 추가
});
useRealtimeEvent('message.read', ({ message_ids: ids = [] }) => {
    setSentMessages((prev) => prev.map((m) => (ids.includes(m.id) ? { ...m, is_read: true } : m)));
});
@endverbatim</x-code-block>
                    <x-code-block title="B. 신호만 받고 서버에서 재조회 (Pages/Home.jsx, Votes.jsx, AppLayout.jsx)">@verbatim
useRealtimeEvent('rotation.updated', () => requestReload());                          // 화면 props 전체
useRealtimeEvent('message.sent',     () => requestReload(['received', 'unreadCount'])); // 필요한 props 만
@endverbatim</x-code-block>
                    <p>
                        <code>requestReload</code> 는 내부에서 Inertia 의 <code>router.reload()</code> / <code>router.reload({ only: [...] })</code> 를 호출해요.
                        같은 순간 여러 곳이 요청하면 <b>한 번으로 합쳐서</b> 보내요.
                    </p>

                    <div class="rt-sub">프론트 ④ 끊김 보정 — <code>AppLayout.jsx</code></div>
                    <p>모바일에서 화면 잠금·네트워크 전환으로 WebSocket 이 끊기면 그 사이 이벤트를 놓쳐요. 그래서 <b>연결이 복구되거나 탭이 다시 보일 때 <code>router.reload()</code> 로 서버 기준으로 따라잡아요.</b> (연속 재조회는 3초 간격 제한)</p>

                    <div class="rt-sub">예외: 게임 화면은 직접 구독한다</div>
                    <p>
                        <code>Pages/Games/TablePoll.jsx</code>, <code>HalliGalli.jsx</code>, <code>LiarGame.jsx</code> 와 <code>Pages/Public/*</code> 는 위 공통 구조 대신 <code>echo</code> 를 직접 써요.
                        해당 화면에 있는 동안만 필요한 채널이기 때문이에요.
                    </p>
                    <x-code-block title="Games/TablePoll.jsx">@verbatim
useEffect(() => {
    const channelName = `table-poll.${eventId}.${tableNo}`;
    const channel = echo.private(channelName);

    channel.listen('.table-poll.voted', (payload) => {         // 누가 한 표 던졌다
        setCounts((prev) => payload.answer === 'yes'
            ? { ...prev, yes: prev.yes + 1 }
            : { ...prev, no:  prev.no  + 1 });
    });

    return () => echo.leave(`private-${channelName}`);         // 화면 떠날 때 반드시 해제
}, [eventId, tableNo]);

// 투표 버튼: HTTP 로 서버에 전송 → 서버가 Redis 집계 후 TablePollVoted 방송 → 같은 테이블 전원(나 포함)이 카운트 +1
postJson('/games/table-poll/vote', { question_index: questionIndex, answer });
@endverbatim</x-code-block>
                    <p>공개 페이지(<code>Public/Poll.jsx</code> 등)는 로그인 없이 보므로 <code>echo.channel('public-poll')</code> 처럼 <b>public 채널</b>을 써요.</p>
                </div>
            </div>

            {{-- 6. 채널 · 이벤트 지도 --}}
            <div class="card rt-sec" id="s-map">
                <div class="card-body">
                    <h2><i class="ti ti-sitemap text-orange me-1"></i> 6. 채널·이벤트 지도</h2>
                    <p class="rt-lead">새 기능을 만들기 전에 비슷한 채널·이벤트가 이미 있는지 먼저 찾아보세요.</p>

                    <div class="rt-sub">채널</div>
                    <div class="table-responsive">
                        <table class="table table-sm rt-table">
                            <thead><tr><th>채널</th><th style="width:80px">종류</th><th>누가 들어올 수 있나</th></tr></thead>
                            <tbody>
                                <tr><td><code>chat.{memberId}</code></td><td>private</td><td>본인</td></tr>
                                <tr><td><code>event-rotation.{eventId}</code></td><td>private</td><td>그 행사 회원</td></tr>
                                <tr><td><code>table-poll.{eventId}.{tableNo}</code></td><td>private</td><td>같은 행사 && 현재 그 테이블 착석 회원</td></tr>
                                <tr><td><code>table-halli.…</code>, <code>table-liar.…</code></td><td>private</td><td>위와 동일</td></tr>
                                <tr><td><code>admin-requests</code></td><td>public</td><td>관리자 화면 (요청 알림)</td></tr>
                                <tr><td><code>event-messages.{eventId}</code></td><td>public</td><td>관리자 메시지 조회 화면</td></tr>
                                <tr><td><code>event-drinks.{eventId}</code></td><td>public</td><td>음료 선택/서빙 알림</td></tr>
                                <tr><td><code>public-poll</code>, <code>public-liar</code>, <code>public-halli</code>, <code>public-connect-four</code></td><td>public</td><td>공개 게임 페이지</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="rt-sub">이벤트 (<code>app/Events/*</code>, 모두 <code>ShouldBroadcastNow</code>)</div>
                    <div class="table-responsive">
                        <table class="table table-sm rt-table">
                            <thead><tr><th>이벤트</th><th>채널</th><th>프론트 이름</th><th>언제</th></tr></thead>
                            <tbody>
                                <tr><td><code>MessageSent</code></td><td><code>chat.{수신자}</code></td><td><code>message.sent</code></td><td>메시지 전송</td></tr>
                                <tr><td><code>MessageRead</code></td><td><code>chat.{발신자}</code></td><td><code>message.read</code></td><td>메시지 읽힘</td></tr>
                                <tr><td><code>AdminRequestRead</code></td><td><code>chat.{회원}</code></td><td><code>request.read</code></td><td>관리자가 요청 확인</td></tr>
                                <tr><td><code>AdminRequestReplied</code></td><td><code>chat.{회원}</code></td><td><code>request.replied</code></td><td>관리자가 요청에 답장</td></tr>
                                <tr><td><code>RotationUpdated</code></td><td><code>event-rotation.{행사}</code></td><td><code>rotation.updated</code></td><td>로테이션 턴 진행</td></tr>
                                <tr><td><code>EventVotingOpened</code></td><td><code>event-rotation.{행사}</code></td><td><code>event.voting.opened</code></td><td>매칭(투표) 시작</td></tr>
                                <tr><td><code>EventClosed</code></td><td><code>event-rotation.{행사}</code></td><td><code>event.closed</code></td><td>행사 종료</td></tr>
                                <tr><td><code>AdminRequestSent</code></td><td><code>admin-requests</code></td><td><code>request.sent</code></td><td>회원이 관리자에게 요청</td></tr>
                                <tr><td><code>EventMessageSent</code></td><td><code>event-messages.{행사}</code></td><td><code>message.sent</code></td><td>행사 단위 메시지(관리자용)</td></tr>
                                <tr><td><code>MemberDrinkChosen</code> / <code>MemberDrinkServed</code></td><td><code>event-drinks.{행사}</code></td><td><code>drink.chosen</code> / <code>drink.served</code></td><td>음료 선택 / 서빙</td></tr>
                                <tr><td><code>TablePollVoted</code> / <code>TablePollQuestionChanged</code></td><td><code>table-poll.{행사}.{테이블}</code></td><td><code>table-poll.voted</code> / <code>table-poll.question</code></td><td>Yes/No 게임</td></tr>
                                <tr><td><code>TableHalliUpdated</code></td><td><code>table-halli.{행사}.{테이블}</code></td><td><code>table-halli.updated</code></td><td>할리갈리</td></tr>
                                <tr><td><code>TableLiarUpdated</code></td><td><code>table-liar.{행사}.{테이블}</code></td><td><code>table-liar.updated</code></td><td>라이어 게임</td></tr>
                                <tr><td><code>PublicPollVoted</code> / <code>PublicPollQuestionChanged</code> / <code>PublicPollPresence</code></td><td><code>public-poll</code></td><td><code>public-poll.voted</code> / <code>.question</code> / <code>.presence</code></td><td>공개 투표 게임</td></tr>
                                <tr><td><code>PublicLiarUpdated</code></td><td><code>public-liar</code></td><td><code>public-liar.updated</code></td><td>공개 라이어</td></tr>
                                <tr><td><code>PublicHalliUpdated</code></td><td><code>public-halli</code></td><td><code>public-halli.updated</code></td><td>공개 할리갈리</td></tr>
                                <tr><td><code>PublicConnectFourUpdated</code></td><td><code>public-connect-four</code></td><td><code>public-connect-four.updated</code></td><td>공개 커넥트포</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
