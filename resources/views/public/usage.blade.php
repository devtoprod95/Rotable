<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>
    <title>로테이블 사용법 안내</title>

    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="로테이블 사용법 안내">
    <meta property="og:description" content="매칭 선택과 애프터 선택 방법을 그림으로 확인하세요.">
    <meta property="og:image" content="{{ asset('images/logo.png') }}">

    {{--
        참가자용 사용법 안내 (공개, 비인증) — 매칭 선택 / 애프터 선택 방법을 참가자 앱 화면 모양으로 그려 보여준다.
        - 채팅방 공지에 이 주소를 넣어 안내한다. (/public/usage/{type}: solo=1:1, wine=와인파티)
        - 화면 문구·버튼 이름은 참가자 앱(Home.jsx / Votes.jsx / AppLayout.jsx)과 맞춰 둔다. 앱 문구가 바뀌면 여기도 함께 고친다.
        - 저장 데이터 없음. 외부 스크립트 없이 HTML/CSS 만 쓴다.
    --}}
    <style>
        * { box-sizing:border-box; }
        html { scroll-behavior:smooth; }
        .sec { scroll-margin-top:12px; }
        body { margin:0; background:#f3f4f6; color:#1f2937; min-height:100vh;
               font-family:'Pretendard','Noto Sans KR','Apple SD Gothic Neo','Malgun Gothic',sans-serif; line-height:1.5; -webkit-text-size-adjust:100%; }
        .wrap { max-width:520px; margin:0 auto; padding:18px 14px 48px; }

        .brand { display:flex; align-items:center; gap:8px; font-weight:800; font-size:1.15rem; margin-bottom:22px; }
        .brand img { height:1.6em; width:auto; }
        .lead  { margin:6px 0 18px; font-size:15px; color:#6b7280; }

        /* ── 구역(섹션) ── */
        .sec { margin-bottom:34px; border-radius:24px; overflow:hidden; background:#fff; box-shadow:0 10px 28px -14px rgba(0,0,0,.35); border:3px solid var(--c); }
        .sec--pink  { --c:#de4a63; --c-d:#cf2f4c; --c-bg:#fff1f3; --c-lt:#fecdd3; }
        .sec--amber { --c:#f59e0b; --c-d:#d97706; --c-bg:#fffbeb; --c-lt:#fde68a; }
        .sec--sky   { --c:#3b82f6; --c-d:#2563eb; --c-bg:#eff6ff; --c-lt:#bfdbfe; }

        .sec__head { background:var(--c); color:#fff; padding:20px 18px 16px; text-align:center; }
        .sec__head .ico { font-size:42px; line-height:1; }
        .sec__head h2   { margin:8px 0 0; font-size:28px; font-weight:900; letter-spacing:-.5px; }
        .sec__head .sub { margin-top:4px; font-size:15px; opacity:.95; }

        .what { margin:16px 14px 0; padding:14px 16px; border-radius:16px; background:var(--c-bg); border:2px dashed var(--c-lt); }
        .what__q { font-size:13px; font-weight:800; color:var(--c-d); }
        .what__a { margin-top:3px; font-size:18px; font-weight:800; line-height:1.45; }
        .what__a b { color:var(--c-d); }

        .facts { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin:12px 14px 0; }
        .fact  { border-radius:14px; background:#f9fafb; padding:10px 12px; }
        .fact__k { font-size:12px; color:#6b7280; font-weight:700; }
        .fact__v { font-size:16px; font-weight:900; color:var(--c-d); }

        .steps { padding:6px 14px 4px; }
        .step  { margin-top:22px; }
        .step__t { display:flex; align-items:center; gap:10px; font-size:20px; font-weight:900; letter-spacing:-.3px; }
        .step__t b { color:var(--c-d); }
        .no { flex:0 0 auto; width:36px; height:36px; border-radius:50%; background:var(--c); color:#fff; font-size:19px; font-weight:900; display:flex; align-items:center; justify-content:center; }
        .step__d { margin:6px 0 0 46px; font-size:15px; color:#4b5563; }
        .step__d b { color:var(--c-d); }
        .down { text-align:center; font-size:24px; color:var(--c-lt); margin-top:14px; line-height:1; }

        .note { margin:18px 14px 16px; padding:14px 16px; border-radius:16px; background:#fff7ed; border:2px solid #fed7aa; font-size:15px; color:#7c2d12; }
        .note b { color:#c2410c; }
        .note__t { font-weight:900; margin-bottom:2px; }

        /* ── 폰 화면 목업 ── */
        .phone { width:100%; max-width:330px; margin:12px auto 0; border:5px solid #1f2937; border-radius:28px; background:#f9fafb; overflow:hidden; box-shadow:0 10px 22px -12px rgba(0,0,0,.4); }
        .phone__bar { height:16px; background:#1f2937; position:relative; }
        .phone__bar::after { content:''; position:absolute; left:50%; top:4px; width:54px; height:7px; margin-left:-27px; border-radius:6px; background:#374151; }
        .scr { padding:12px 11px 11px; }
        .nav { display:flex; border-top:1px solid #e5e7eb; background:#fff; }
        .nav div { flex:1; text-align:center; padding:7px 0 6px; font-size:10.5px; color:#9ca3af; font-weight:700; }
        .nav div.on { color:#cf2f4c; }
        .nav div span { display:block; font-size:16px; line-height:1.1; }

        .m-h  { margin:0; font-size:16px; font-weight:900; }
        .m-p  { margin:4px 0 0; font-size:11.5px; color:#6b7280; line-height:1.5; }
        .m-p b { color:#cf2f4c; }
        .m-pill { display:inline-block; margin-top:7px; background:rgba(207,47,76,.1); color:#cf2f4c; font-weight:800; font-size:11px; border-radius:99px; padding:3px 9px; }
        .m-card { margin-top:8px; border:1px solid #bae6fd; background:#f0f9ff; border-radius:12px; padding:9px 10px; }
        .m-card.sel { box-shadow:0 0 0 3px #cf2f4c; }
        .m-card__top { display:flex; align-items:center; gap:6px; font-weight:800; font-size:14px; }
        .m-chip  { font-size:10px; font-weight:800; background:#f3f4f6; color:#4b5563; border-radius:99px; padding:2px 7px; }
        .m-chip.amber { background:#fef3c7; color:#b45309; }
        .m-sub { margin-top:5px; font-size:11px; color:#6b7280; }
        .m-check { margin-left:auto; width:24px; height:24px; border-radius:50%; border:1.5px solid #cbd5e1; color:transparent; font-weight:900; display:flex; align-items:center; justify-content:center; background:#fff; font-size:13px; }
        .m-check.on { background:#cf2f4c; border-color:#cf2f4c; color:#fff; }
        .m-btn { margin-top:10px; text-align:center; border-radius:14px; padding:11px 0; font-size:14px; font-weight:800; background:#cf2f4c; color:#fff; }
        .m-tip { margin:9px 0 0; padding:9px 10px; border:1px solid #fde68a; background:#fffbeb; border-radius:12px; font-size:11px; color:#92400e; line-height:1.5; }
        .m-tip b { font-size:12.5px; }

        /* 눌러야 할 곳 강조 */
        .hl { position:relative; box-shadow:0 0 0 3px #facc15, 0 0 0 7px rgba(250,204,21,.35) !important; }
        .hl::after { content:'👆 여기!'; position:absolute; right:6px; top:-13px; background:#facc15; color:#1f2937; font-size:11px; font-weight:900; border-radius:99px; padding:2px 8px; white-space:nowrap; }

        .dim { background:rgba(17,24,39,.55); margin:-12px -11px -11px; padding:22px 14px; }
        .modal { background:#fff; border-radius:18px; padding:16px 12px 12px; text-align:center; }
        .modal .big { font-size:30px; line-height:1; }
        .modal h4 { margin:6px 0 0; font-size:14.5px; font-weight:900; }
        .modal p  { margin:6px 0 0; font-size:11px; color:#6b7280; line-height:1.6; }
        .modal p b { color:#e11d48; }
        .modal .r2 { display:flex; gap:7px; margin-top:12px; }
        .modal .r2 div { flex:1; border-radius:12px; padding:10px 0; font-size:13px; font-weight:800; position:relative; }
        .modal .cancel { background:#f3f4f6; color:#4b5563; }
        .modal .ok { background:#cf2f4c; color:#fff; }

        .res { border:1px solid #fecdd3; border-radius:14px; background:linear-gradient(135deg,#fff1f2,#fdf2f8); padding:12px; text-align:center; }
        .res .big { font-size:26px; }
        .res h4 { margin:3px 0 0; font-size:14px; font-weight:900; color:#e11d48; }
        .res p  { margin:3px 0 0; font-size:11px; color:#f43f5e; }
        .res .num { display:inline-block; margin-top:8px; background:#fff; border-radius:10px; padding:6px 14px; font-size:16px; font-weight:900; color:#e11d48; box-shadow:0 0 0 1px #ffe4e6; }

        .pick { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:22px; }
        .pick > a { border-radius:18px; padding:14px 10px; text-align:center; background:#fff; border:3px solid var(--c); box-shadow:0 6px 16px -10px rgba(0,0,0,.4); }
        .pick > a { display:block; text-decoration:none; color:inherit; -webkit-tap-highlight-color:transparent; }
        .pick > a:active { transform:scale(.97); }
        .pick .go { margin-top:8px; font-size:12px; font-weight:800; color:var(--c-d); }
        .pick .ico { font-size:30px; line-height:1; }
        .pick .t { margin-top:6px; font-size:17px; font-weight:900; color:var(--c-d); }
        .pick .d { margin-top:3px; font-size:13px; color:#4b5563; line-height:1.4; }


        /* ── 전체 흐름 안내용 추가 목업 ── */
        .m-field { margin-top:7px; }
        .m-field__k { font-size:10.5px; font-weight:800; color:#4b5563; }
        .m-field__v { margin-top:2px; border:1px solid #d1d5db; background:#fff; border-radius:9px; padding:7px 9px; font-size:11.5px; color:#9ca3af; }
        .m-field__v.fill { color:#1f2937; }
        .m-turn { margin-top:8px; border:1px solid #e5e7eb; border-radius:14px; background:#fff; overflow:hidden; }
        .m-turn__h { display:flex; justify-content:space-between; align-items:center; background:#f9fafb; padding:7px 10px; border-bottom:1px solid #f3f4f6; }
        .m-turn__h b { background:#cf2f4c; color:#fff; font-size:11px; border-radius:8px; padding:3px 8px; }
        .m-turn__h span { font-size:10px; color:#9ca3af; font-weight:700; }
        .m-turn__b { padding:8px; }
        .m-chip.rose { background:rgba(207,47,76,.1); color:#cf2f4c; }
        .m-chip.pink { background:#cf2f4c; color:#fff; }
        .m-tabs { display:flex; flex-wrap:wrap; gap:5px; margin-top:8px; }
        .m-tabs span { font-size:10.5px; font-weight:800; border-radius:99px; padding:3px 9px; background:#f3f4f6; color:#4b5563; }
        .m-tabs span.on { background:#cf2f4c; color:#fff; }
        .m-q { margin-top:7px; border:1px solid #e5e7eb; background:#fff; border-radius:12px; padding:9px 10px; font-size:11.5px; font-weight:700; }
        .m-bubble { margin-top:7px; border:1px solid #e5e7eb; background:#fff; border-radius:12px; padding:9px 10px; font-size:11.5px; }
        .m-bubble small { display:block; color:#9ca3af; font-size:10px; margin-bottom:2px; }
        .m-area { margin-top:7px; border:1px solid #d1d5db; background:#fff; border-radius:9px; padding:9px; font-size:11.5px; color:#9ca3af; min-height:50px; }
        .m-games { display:grid; grid-template-columns:1fr 1fr; gap:6px; margin-top:8px; }
        .m-games div { border:1px solid #e5e7eb; background:#fff; border-radius:12px; padding:9px 4px; text-align:center; font-size:11px; font-weight:800; }
        .m-games div span { display:block; font-size:20px; }
        .jump { display:block; margin:14px 14px 0; text-align:center; text-decoration:none; font-size:14px; font-weight:900; color:var(--c-d); background:var(--c-bg); border:2px dashed var(--c-lt); border-radius:14px; padding:11px 0; }

        .refs { display:flex; flex-wrap:wrap; gap:8px; margin:10px 0 0 46px; }
        .ref { display:inline-block; text-decoration:none; font-size:13px; font-weight:900; color:#fff; background:var(--c-d); border-radius:99px; padding:7px 13px; box-shadow:0 4px 10px -5px rgba(0,0,0,.5); }
        .ref--pink  { background:#cf2f4c; }
        .ref--amber { background:#d97706; }
        .stepper a.term--pink  { border-color:#fecdd3; color:#cf2f4c; }
        .stepper a.term--amber { border-color:#fde68a; color:#b45309; }
        .stepper a.term--pink.on  { border-color:#cf2f4c; background:#fff1f3; color:#cf2f4c; }
        .stepper a.term--amber.on { border-color:#f59e0b; background:#fffbeb; color:#b45309; }
        .ref:active { transform:scale(.97); }
        .term-head { margin:26px 14px 0; text-align:center; font-size:18px; font-weight:900; color:var(--c-d); }
        .sec--nested { margin:14px 10px 0; box-shadow:none; }
        .sec--nested .jump--back { margin-bottom:16px; }
        /* ── 순서 바(상단 고정): 전체 순서를 보여주고, 누르면 해당 단계로 이동 ── */
        .stepper { position:sticky; top:0; z-index:20; margin:0 -14px 18px; padding:8px 14px 9px; background:rgba(243,244,246,.96); backdrop-filter:blur(6px); border-bottom:1px solid #e5e7eb; }
        .stepper__t { font-size:11.5px; font-weight:800; color:#6b7280; margin-bottom:6px; }
        .stepper__row { display:flex; gap:6px; overflow-x:auto; scrollbar-width:none; -webkit-overflow-scrolling:touch; padding-bottom:2px; }
        .stepper__row::-webkit-scrollbar { display:none; }
        .stepper a { flex:0 0 auto; display:flex; align-items:center; gap:5px; text-decoration:none; background:#fff; color:#4b5563; border:2px solid #e5e7eb; border-radius:99px; padding:5px 11px 5px 6px; font-size:13px; font-weight:800; white-space:nowrap; }
        .stepper a i { font-style:normal; width:21px; height:21px; border-radius:50%; background:#e5e7eb; color:#4b5563; font-size:12px; font-weight:900; display:flex; align-items:center; justify-content:center; }
        .stepper a.term { border-style:dashed; padding-left:9px; }
        .stepper a.term i { background:none; width:auto; }
        .stepper a.on { border-color:#3b82f6; color:#2563eb; background:#eff6ff; }
        .stepper a.on i { background:#3b82f6; color:#fff; }
        .step { scroll-margin-top:84px; }
        .sec--nested { scroll-margin-top:84px; }
        .step__t { font-size:21px; }
        .step__d { font-size:15.5px; font-weight:600; }
        .try { display:block; margin:0 0 22px; text-align:center; text-decoration:none; background:#3b82f6; color:#fff; font-size:20px; font-weight:900; border-radius:20px; padding:16px 0 14px; box-shadow:0 10px 22px -10px rgba(37,99,235,.7); }
        .try small { display:block; margin-top:3px; font-size:12.5px; font-weight:700; opacity:.9; }
        .try:active { transform:scale(.98); }
        .foot { text-align:center; font-size:13px; font-weight:800; letter-spacing:2px; color:#9ca3af; margin-top:8px; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="brand"><img src="{{ asset('images/logo.png') }}" alt="ROTABLE"> 로테이블 사용법 안내</div>

    @if ($type === 'wine')
<nav class="stepper" id="stepper"><div class="stepper__t">📍 순서 · 누르면 바로 이동</div><div class="stepper__row"><a href="#step-1" data-step="1"><i>1</i><span>입장등록</span></a><a href="#step-2" data-step="2"><i>2</i><span>홈</span></a><a href="#step-3" data-step="3"><i>3</i><span>카드</span></a><a href="#step-4" data-step="4"><i>4</i><span>메시지</span></a><a href="#step-5" data-step="5"><i>5</i><span>요청</span></a><a href="#step-6" data-step="6"><i>6</i><span>게임</span></a><a href="#step-7" data-step="7"><i>7</i><span>매칭</span></a><a href="#sec-wine-match" class="term term--pink" data-step="sec-wine-match"><i>📖</i><span>매칭 선택이란?</span></a></div></nav>
<section class="sec sec--sky" id="sec-flow"><div class="sec__head"><div class="ico">🧭</div><h2>전체 흐름</h2><div class="sub">처음이라면 여기부터 따라와 보세요</div></div><div class="what"><div class="what__q">❓ 어떻게 진행되나요?</div><div class="what__a"><b>입장 → 대화 → 매칭 선택 → 결과</b> 순서예요. 한 번에 다 외우지 않아도 돼요, 화면의 버튼만 따라오면 돼요 😊</div></div><div class="note" style="margin-top:14px; background:#eff6ff; border-color:#bfdbfe; color:#1e3a8a;"><div class="note__t" style="color:#1d4ed8;">📱 앱 설치는 필요 없어요!</div>행사장에서 <b style="color:#1d4ed8;">QR코드를 카메라로 찍으면</b> 바로 시작돼요.</div><div class="steps"><div class="step" id="step-1"><div class="step__t"><span class="no">1</span><span>행사 <b>QR코드</b>로 <b>입장등록</b></span></div><div class="step__d">현장에서 받은 번호표 · 핸드폰 번호 · 비밀번호 4자리를 입력해요. <b>다시 들어올 땐 같은 정보로 로그인</b>해요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">입장등록</p><p class="m-p"><b>QR코드</b>를 카메라로 찍으면 열려요.</p><div class="m-tabs"><span class="on">남</span><span>여</span></div><div class="m-field"><div class="m-field__k">번호표</div><div class="m-field__v fill hl">받으신 번호표 (예: 3)</div></div><div class="m-field"><div class="m-field__k">핸드폰 번호</div><div class="m-field__v fill">01012345678</div></div><div class="m-field"><div class="m-field__k">비밀번호 (4자리)</div><div class="m-field__v fill">● ● ● ●</div></div><div class="m-field"><div class="m-field__v">지역 · MBTI · 이상형 등 프로필 …</div></div><div class="m-btn">입장</div></div></div></div><div class="down">▼</div><div class="step" id="step-2"><div class="step__t"><span class="no">2</span><span><b>홈</b>에서 내 테이블·상대 보기</span></div><div class="step__d">로테이션이 바뀔 때마다 새 칸(테이블 번호 포함)이 자동으로 생겨요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">3호님, 로테이션 기록표예요 👋</p><p class="m-p">운영진이 다음 로테이션을 진행하면 <b>새 칸이 위로 자동으로 생겨요.</b></p><div class="m-turn"><div class="m-turn__h"><b>2번 째 로테이션 (2번 테이블)</b><span>만난 상대 1명</span></div><div class="m-turn__b"><div class="m-card"><div class="m-card__top">👩 7호</div><div class="m-sub">회사원 · 95년생 · 163cm · INFJ</div></div></div></div><div class="m-turn"><div class="m-turn__h"><b>1번 째 로테이션 (2번 테이블)</b><span>만난 상대 1명</span></div><div class="m-turn__b"><div class="m-card"><div class="m-card__top">👩 4호</div><div class="m-sub">디자이너 · 94년생 · 165cm · ENFP</div></div></div></div></div><div class="nav"><div class="on"><span>🏠</span>홈</div><div class=""><span>💬</span>메시지</div><div class=""><span>💝</span>매칭하기</div><div class=""><span>📮</span>요청</div></div></div></div><div class="down">▼</div><div class="step" id="step-3"><div class="step__t"><span class="no">3</span><span>카드 <b>버튼</b> 알아보기</span></div><div class="step__d"><b>ℹ️ 상세</b> = 프로필 · <b>🔮 MBTI 케미</b> = 궁합 · <b>💌 전달</b> = 익명 메시지</div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">상대 카드</p><div class="m-card"><div class="m-card__top">👩 7호 <span class="m-chip hl">ℹ️ 상세</span><span class="m-chip rose hl">🔮 MBTI 케미</span><span class="m-chip pink hl" style="margin-left:auto;">💌 전달</span></div><div class="m-sub">회사원 · 95년생 · 163cm · INFJ</div></div></div><div class="nav"><div class="on"><span>🏠</span>홈</div><div class=""><span>💬</span>메시지</div><div class=""><span>💝</span>매칭하기</div><div class=""><span>📮</span>요청</div></div></div></div><div class="down">▼</div><div class="step" id="step-4"><div class="step__t"><span class="no">4</span><span><b>메시지</b> 탭에서 확인하기</span></div><div class="step__d">받은·보낸 익명 메시지가 모여요. 보낼 수 있는 횟수가 정해져 있어요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">메시지함 💌</p><p class="m-p">받은/보낸 익명 메시지를 확인하세요.</p><div class="m-bubble"><small>익명의 상대 · 받은 메시지</small>오늘 대화 정말 즐거웠어요 😊</div></div><div class="nav"><div class=""><span>🏠</span>홈</div><div class="on"><span>💬</span>메시지</div><div class=""><span>💝</span>매칭하기</div><div class=""><span>📮</span>요청</div></div></div></div><div class="down">▼</div><div class="step" id="step-5"><div class="step__t"><span class="no">5</span><span>필요한 게 있으면 <b>요청</b></span></div><div class="step__d">물이 필요하거나 문의할 일을 운영진에게 바로 알려요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">요청하기 ✋</p><div class="m-area">요청 내용을 입력하세요. (예: 물이 필요해요.)</div><div class="m-btn">요청 보내기</div></div><div class="nav"><div class=""><span>🏠</span>홈</div><div class=""><span>💬</span>메시지</div><div class=""><span>💝</span>매칭하기</div><div class="on"><span>📮</span>요청</div></div></div></div><div class="down">▼</div><div class="step" id="step-6"><div class="step__t"><span class="no">6</span><span>로테이션 중엔 <b>게임</b> 탭</span></div><div class="step__d">테이블 사람들과 하는 아이스브레이킹 게임이에요. 매칭이 시작되면 사라져요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">게임 🎮</p><div class="m-games"><div><span>🙋</span>Yes or No</div><div><span>🖼️</span>이미지게임</div><div><span>⚖️</span>밸런스 게임</div></div></div><div class="nav"><div class=""><span>🏠</span>홈</div><div class=""><span>💬</span>메시지</div><div class=""><span>💝</span>매칭하기</div><div class=""><span>📮</span>요청</div><div class="on"><span>🎮</span>게임</div></div></div></div><div class="down">▼</div><div class="step" id="step-7"><div class="step__t"><span class="no">7</span><span><b>매칭하기</b>에서 상대 고르기</span></div><div class="step__d">마음에 든 상대 최대 3명. 결과는 다음 날 오전 9시 이후에 확인해요.</div><div class="refs"><a class="ref ref--pink" href="#sec-wine-match">💘 매칭 선택이란? ▶</a></div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">매칭하기 💝</p><p class="m-p">마음에 든 상대를 최대 3명까지 선택하세요.</p></div><div class="nav"><div class=""><span>🏠</span>홈</div><div class=""><span>💬</span>메시지</div><div class="on"><span>💝</span>매칭하기</div><div class=""><span>📮</span>요청</div></div></div></div></div><div class="term-head">📖 용어 자세히 보기</div><section class="sec sec--nested sec--pink" id="sec-wine-match">
        <div class="sec__head"><div class="ico">💘</div><h2>매칭 선택</h2><div class="sub">마음에 든 상대를 고르는 투표</div></div>
        <div class="what"><div class="what__q">❓ 매칭 선택이 뭔가요?</div><div class="what__a">오늘 만난 분들 중 <b>마음에 든 상대를 최대 3명</b>까지 고르는 거예요. <b>서로 골랐다면 매칭 성공!</b> 💕</div></div>
        <div class="facts"><div class="fact"><div class="fact__k">몇 명?</div><div class="fact__v">최대 3명</div></div><div class="fact"><div class="fact__k">언제?</div><div class="fact__v">로테이션이 끝난 뒤</div></div><div class="fact"><div class="fact__k">바꿀 수 있나요?</div><div class="fact__v">⭕ 다음 날 오전 9시 전까지</div></div><div class="fact"><div class="fact__k">결과는?</div><div class="fact__v">다음 날 오전 9시 이후</div></div></div>
        <div class="steps"><div class="step"><div class="step__t"><span class="no">1</span><span>아래 <b>[매칭하기]</b> 탭을 눌러요</span></div><div class="step__d">로테이션이 끝나고 운영진이 시작하면 열려요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">로테이블 🥂</p><p class="m-p">로테이션이 모두 끝나면 <b>매칭하기</b> 탭이 열려요.</p></div><div class="nav"><div class="on"><span>🏠</span>홈</div><div class=""><span>💬</span>메시지</div><div class="hl"><span>💝</span>매칭하기</div><div class=""><span>📮</span>요청</div></div></div></div><div class="down">▼</div><div class="step"><div class="step__t"><span class="no">2</span><span>마음에 든 상대 카드를 눌러요</span></div><div class="step__d">누르면 ✓ 체크, 다시 누르면 해제돼요. (최대 3명)</div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">매칭하기 💝</p><p class="m-p">마음에 든 상대를 최대 3명까지 선택하세요.</p><div class="m-card sel"><div class="m-card__top">👨 3호 <span class="m-chip">ℹ️ 상세</span><span class="m-check on">✓</span></div><div class="m-sub">회사원 · 93년생 · 178cm · ENFP</div></div><div class="m-card"><div class="m-card__top">👨 5호 <span class="m-chip">ℹ️ 상세</span><span class="m-check hl">✓</span></div><div class="m-sub">디자이너 · 95년생 · 175cm · INFJ</div></div><div class="m-card sel"><div class="m-card__top">👨 8호 <span class="m-chip">ℹ️ 상세</span><span class="m-check on">✓</span></div><div class="m-sub">개발자 · 94년생 · 180cm · ISTP</div></div></div></div></div><div class="down">▼</div><div class="step"><div class="step__t"><span class="no">3</span><span>아래 <b>[매칭 저장]</b> 버튼을 꼭 눌러요</span></div><div class="step__d">저장을 눌러야 선택이 반영돼요!</div><div class="phone"><div class="phone__bar"></div><div class="scr"><div class="m-card sel"><div class="m-card__top">👨 3호 <span class="m-chip">ℹ️ 상세</span><span class="m-check on">✓</span></div></div><div class="m-card sel"><div class="m-card__top">👨 8호 <span class="m-chip">ℹ️ 상세</span><span class="m-check on">✓</span></div></div><div class="m-btn hl">매칭 저장 (2/3)</div></div><div class="nav"><div class=""><span>🏠</span>홈</div><div class=""><span>💬</span>메시지</div><div class="on"><span>💝</span>매칭하기</div><div class=""><span>📮</span>요청</div></div></div></div><div class="down">▼</div><div class="step"><div class="step__t"><span class="no">4</span><span>다음 날 오전 9시 이후 <b>[매칭하기]</b> 탭에서 확인해요</span></div><div class="step__d">서로 선택했다면 연락처가 공개돼요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><div class="res"><div class="big">💘</div><h4>축하해요! 1명과 서로 통했어요</h4><p>연락처를 확인하고 먼저 연락해 보세요 📞</p><div class="num">010-1234-5678</div></div></div><div class="nav"><div class=""><span>🏠</span>홈</div><div class=""><span>💬</span>메시지</div><div class="on"><span>💝</span>매칭하기</div><div class=""><span>📮</span>요청</div></div></div></div></div>
        <div class="note"><div class="note__t">⚠️ 꼭 알아두세요</div><b>서로(쌍방) 선택한 상대</b>와만 매칭되고 연락처가 공개돼요. 매칭이 안 돼도 <b>나를 선택한 사람 수</b>는 볼 수 있어요 ⭐</div>
    <a class="jump jump--back" href="#sec-flow">↩ 전체 흐름으로 돌아가기</a></section><div class="note"><div class="note__t">💡 막히면 이렇게 해요</div>화면이 안 바뀌면 새로고침하고, 그래도 모르겠으면 <b>운영진에게 편하게 물어보세요.</b></div></section>
    @else
<nav class="stepper" id="stepper"><div class="stepper__t">📍 순서 · 누르면 바로 이동</div><div class="stepper__row"><a href="#step-1" data-step="1"><i>1</i><span>입장등록</span></a><a href="#step-2" data-step="2"><i>2</i><span>홈</span></a><a href="#step-3" data-step="3"><i>3</i><span>카드</span></a><a href="#step-4" data-step="4"><i>4</i><span>질문카드</span></a><a href="#step-5" data-step="5"><i>5</i><span>선택</span></a><a href="#step-6" data-step="6"><i>6</i><span>결과</span></a><a href="#step-7" data-step="7"><i>7</i><span>어필</span></a><a href="#sec-after" class="term term--amber" data-step="sec-after"><i>📖</i><span>애프터 선택이란?</span></a><a href="#sec-match" class="term term--pink" data-step="sec-match"><i>📖</i><span>매칭 선택이란?</span></a></div></nav>
<section class="sec sec--sky" id="sec-flow"><div class="sec__head"><div class="ico">🧭</div><h2>전체 흐름</h2><div class="sub">처음이라면 여기부터 따라와 보세요</div></div><div class="what"><div class="what__q">❓ 어떻게 진행되나요?</div><div class="what__a"><b>입장 → 대화 → 선택 → 결과</b> 순서예요. 한 번에 다 외우지 않아도 돼요, 화면의 버튼만 따라오면 돼요 😊</div></div><div class="note" style="margin-top:14px; background:#eff6ff; border-color:#bfdbfe; color:#1e3a8a;"><div class="note__t" style="color:#1d4ed8;">📱 앱 설치는 필요 없어요!</div>행사장에서 <b style="color:#1d4ed8;">QR코드를 카메라로 찍으면</b> 바로 시작돼요.</div><div class="steps"><div class="step" id="step-1"><div class="step__t"><span class="no">1</span><span>행사 <b>QR코드</b>로 <b>입장등록</b></span></div><div class="step__d">현장에서 받은 번호표 · 핸드폰 번호 · 비밀번호 4자리를 입력해요. <b>다시 들어올 땐 같은 정보로 로그인</b>해요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">입장등록</p><p class="m-p"><b>QR코드</b>를 카메라로 찍으면 열려요.</p><div class="m-tabs"><span class="on">남</span><span>여</span></div><div class="m-field"><div class="m-field__k">번호표</div><div class="m-field__v fill hl">받으신 번호표 (예: 3)</div></div><div class="m-field"><div class="m-field__k">핸드폰 번호</div><div class="m-field__v fill">01012345678</div></div><div class="m-field"><div class="m-field__k">비밀번호 (4자리)</div><div class="m-field__v fill">● ● ● ●</div></div><div class="m-field"><div class="m-field__v">지역 · MBTI · 이상형 등 프로필 …</div></div><div class="m-btn">입장</div></div></div></div><div class="down">▼</div><div class="step" id="step-2"><div class="step__t"><span class="no">2</span><span><b>홈</b>에서 만난 상대 보기</span></div><div class="step__d">로테이션이 바뀔 때마다 새 카드가 자동으로 생겨요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">3호님, 로테이션 기록표예요 👋</p><p class="m-p">운영진이 로테이션을 진행하면 <b>새 상대 카드</b>가 자동으로 생겨요.</p><div class="m-turn"><div class="m-turn__h"><b>2번 째 로테이션</b></div><div class="m-turn__b"><div class="m-card"><div class="m-card__top">👩 7호 <span class="m-chip">ℹ️ 상세</span><span class="m-check">✓</span></div><div class="m-sub">회사원 · 95년생 · 163cm · INFJ</div></div></div></div><div class="m-turn"><div class="m-turn__h"><b>1번 째 로테이션</b></div><div class="m-turn__b"><div class="m-card"><div class="m-card__top">👩 4호 <span class="m-chip">ℹ️ 상세</span><span class="m-check">✓</span></div><div class="m-sub">디자이너 · 94년생 · 165cm · ENFP</div></div></div></div></div><div class="nav"><div class="on"><span>🏠</span>홈</div><div class=""><span>❓</span>질문카드</div><div class=""><span>💝</span>매칭 결과</div><div class=""><span>💌</span>어필</div></div></div></div><div class="down">▼</div><div class="step" id="step-3"><div class="step__t"><span class="no">3</span><span>카드 <b>버튼</b> 알아보기</span></div><div class="step__d"><b>ℹ️ 상세</b> = 프로필 보기 · <b>🔮 MBTI 케미</b> = 궁합 보기</div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">상대 카드</p><div class="m-card"><div class="m-card__top">👩 7호 <span class="m-chip hl">ℹ️ 상세</span><span class="m-chip rose hl">🔮 MBTI 케미</span><span class="m-check">✓</span></div><div class="m-sub">회사원 · 95년생 · 163cm · INFJ</div></div></div><div class="nav"><div class="on"><span>🏠</span>홈</div><div class=""><span>❓</span>질문카드</div><div class=""><span>💝</span>매칭 결과</div><div class=""><span>💌</span>어필</div></div></div></div><div class="down">▼</div><div class="step" id="step-4"><div class="step__t"><span class="no">4</span><span>대화가 막히면 <b>질문카드</b></span></div><div class="step__d">탭을 열면 대화 주제 질문이 나와요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">질문카드 ❓</p><p class="m-p">대화가 막힐 때 꺼내 써 보세요.</p><div class="m-tabs"><span class="on">가볍게 시작</span><span>웃음 터지는 질문</span><span>술 &amp; 음식</span><span>연애관</span></div><div class="m-q">오늘 여기까지 오는 길은 어땠어요?</div><div class="m-q">주말엔 보통 어떻게 보내세요?</div></div><div class="nav"><div class=""><span>🏠</span>홈</div><div class="on"><span>❓</span>질문카드</div><div class=""><span>💝</span>매칭 결과</div><div class=""><span>💌</span>어필</div></div></div></div><div class="down">▼</div><div class="step" id="step-5"><div class="step__t"><span class="no">5</span><span>마음에 든 상대 <b>선택</b>하기</span></div><div class="step__d">💘 매칭은 <b>로테이션이 끝날 때마다</b> 뜨는 창에서 골라요. ☕ 애프터는 마지막 로테이션에 딱 1명. 둘은 서로 달라요.</div><div class="refs"><a class="ref ref--amber" href="#sec-after">☕ 애프터 선택이란? ▶</a><a class="ref ref--pink" href="#sec-match">💘 매칭 선택이란? ▶</a></div><div class="phone"><div class="phone__bar"></div><div class="scr"><div class="m-tip"><b>💘 매칭 선택</b> 최대 3명 · 로테이션이 끝날 때마다 [패스] / [매칭 희망]<br><b>☕ 애프터 선택</b> 딱 1명 · 확정하면 변경 불가</div></div></div></div><div class="down">▼</div><div class="step" id="step-6"><div class="step__t"><span class="no">6</span><span><b>매칭 결과</b> 확인하기</span></div><div class="step__d">서로 선택했다면 연락처가 공개돼요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><div class="res"><div class="big">💘</div><h4>축하해요! 1명과 서로 통했어요</h4><p>연락처를 확인하고 먼저 연락해 보세요 📞</p></div></div><div class="nav"><div class=""><span>🏠</span>홈</div><div class=""><span>❓</span>질문카드</div><div class="on"><span>💝</span>매칭 결과</div><div class=""><span>💌</span>어필</div></div></div></div><div class="down">▼</div><div class="step" id="step-7"><div class="step__t"><span class="no">7</span><span><b>어필</b> 보내기</span></div><div class="step__d">이어지지 않은 상대에게 딱 1번. 매칭 종료 뒤에만 열려요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">어필 💌</p><p class="m-p">매칭이 이어지지 않은 상대에게 마음을 한 번 전해보세요. 내 번호표가 함께 보여요.</p><div class="m-tabs"><span class="on">받은 어필</span><span>보낸 어필</span></div><div class="m-bubble"><small>3호님의 어필</small>오늘 대화 즐거웠어요 :)</div></div><div class="nav"><div class=""><span>🏠</span>홈</div><div class=""><span>❓</span>질문카드</div><div class=""><span>💝</span>매칭 결과</div><div class="on"><span>💌</span>어필</div></div></div></div><a class="try" style="margin:16px 0 0;" href="{{ route('public.demo') }}">👆 직접 해보기<small>실제 앱처럼 눌러 보는 체험 화면 (저장되지 않아요)</small></a></div><div class="term-head">📖 용어 자세히 보기</div><section class="sec sec--nested sec--amber" id="sec-after">
        <div class="sec__head"><div class="ico">☕</div><h2>애프터 선택</h2><div class="sub">끝나고 같이 커피·식사할 딱 1명</div></div>
        <div class="what"><div class="what__q">❓ 애프터 선택이 뭔가요?</div><div class="what__a">소개팅이 끝나고 <b>커피나 식사를 함께하고 싶은 딱 1명</b>을 고르는 거예요. <b>서로 골랐을 때만</b> 번호가 공개돼요 ☕</div></div>
        <div class="facts"><div class="fact"><div class="fact__k">몇 명?</div><div class="fact__v">만난 상대 중 딱 1명</div></div><div class="fact"><div class="fact__k">언제?</div><div class="fact__v">마지막 로테이션 때</div></div><div class="fact"><div class="fact__k">바꿀 수 있나요?</div><div class="fact__v">❌ 한 번 확정하면 불가</div></div><div class="fact"><div class="fact__k">번호 공개</div><div class="fact__v">서로 선택했을 때만</div></div></div>
        <div class="steps"><div class="step"><div class="step__t"><span class="no">1</span><span>상대 카드의 <b>[☕ 애프터]</b> 버튼을 눌러요</span></div><div class="step__d">마지막 로테이션이 되면 <b>지금까지 만난 모든 상대</b> 카드에 버튼이 생겨요. 마지막 사람만 고르는 게 아니에요!</div><div class="phone"><div class="phone__bar"></div><div class="scr"><div class="m-tip"><b>☕ 애프터 신청이 열렸어요</b><br>만난 상대 카드의 ☕ 애프터 버튼으로 <b>딱 1명</b>만 선택할 수 있어요.</div><div class="m-card"><div class="m-card__top">👨 3호 <span class="m-chip">ℹ️ 상세</span><span class="m-chip amber hl" style="margin-left:auto;">☕ 애프터</span></div><div class="m-sub">회사원 · 93년생 · 178cm · ENFP</div></div><div class="m-card"><div class="m-card__top">👨 5호 <span class="m-chip">ℹ️ 상세</span><span class="m-chip amber" style="margin-left:auto;">☕ 애프터</span></div><div class="m-sub">디자이너 · 95년생 · 175cm · INFJ</div></div></div></div></div><div class="down">▼</div><div class="step"><div class="step__t"><span class="no">2</span><span>확인 창에서 <b>[확정하기]</b>를 눌러요</span></div><div class="step__d">신중하게! 확정하면 바꿀 수 없어요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><div class="dim"><div class="modal"><div class="big">☕</div><h4>3호님께 애프터를 신청할까요?</h4><p>애프터는 <b>딱 1명</b>만 선택할 수 있고,<br><b>한 번 선택하면 바꿀 수 없어요.</b><br>서로 선택한 경우에만 번호가 공개돼요.</p><div class="r2"><div class="cancel">취소</div><div class="ok hl">확정하기</div></div></div></div></div></div></div><div class="down">▼</div><div class="step"><div class="step__t"><span class="no">3</span><span>운영진이 발표하면 <b>결과 창</b>이 떠요</span></div><div class="step__d">서로 선택했다면 번호가, 아니면 연결되지 않았다는 안내가 나와요. 닫아도 <b>홈</b>에서 다시 볼 수 있어요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><div class="res"><div class="big">☕💘</div><h4>3호님과 서로 애프터를 선택했어요!</h4><p>먼저 연락해서 식사나 카페에 함께 가보세요 ☕🍽️</p><div class="num">010-1234-5678</div></div></div></div></div></div>
        <div class="note"><div class="note__t">⚠️ 꼭 알아두세요</div>애프터는 <b>매칭 선택과 별개</b>예요. 커피나 식사를 <b>함께할 상대가 있을 때만</b> 선택해 주세요. 서로 선택하지 않으면 번호는 공개되지 않아요.</div>
    <a class="jump jump--back" href="#sec-flow">↩ 전체 흐름으로 돌아가기</a></section><section class="sec sec--nested sec--pink" id="sec-match">
        <div class="sec__head"><div class="ico">💘</div><h2>매칭 선택</h2><div class="sub">마음에 든 상대를 고르는 투표</div></div>
        <div class="what"><div class="what__q">❓ 매칭 선택이 뭔가요?</div><div class="what__a">오늘 만난 분들 중 <b>마음에 든 상대를 최대 3명</b>까지 고르는 거예요. <b>서로 골랐다면 매칭 성공!</b> 💕</div></div>
        <div class="facts"><div class="fact"><div class="fact__k">몇 명?</div><div class="fact__v">최대 3명</div></div><div class="fact"><div class="fact__k">언제?</div><div class="fact__v">매 로테이션이 끝날 때마다 (선택 창이 떠요)</div></div><div class="fact"><div class="fact__k">바꿀 수 있나요?</div><div class="fact__v">⭕ 종료 전까지 홈에서</div></div><div class="fact"><div class="fact__k">결과는?</div><div class="fact__v">[매칭 결과] 탭</div></div></div>
        <div class="steps"><div class="step"><div class="step__t"><span class="no">1</span><span>로테이션이 끝나면 뜨는 창에서 <b>[매칭 희망]</b> 또는 <b>[패스]</b></span></div><div class="step__d">방금 대화한 상대가 마음에 들면 [매칭 희망]을 눌러요. <b>바로 저장돼요.</b> 둘 중 하나를 꼭 눌러야 창이 닫혀요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><div class="dim"><div class="modal"><div class="big">💘</div><h4>방금 대화한 3호님과<br>매칭을 희망하나요?</h4><p>최대 3명 · 종료 전까지 홈에서 바꿀 수 있어요</p><div class="r2"><div class="cancel">패스</div><div class="ok hl">💘 매칭 희망</div></div></div></div></div></div></div><div class="down">▼</div><div class="step"><div class="step__t"><span class="no">2</span><span>바꾸고 싶으면 <b>홈</b>에서 상대 카드를 눌러요</span></div><div class="step__d">누르면 ✓ 체크, 다시 누르면 해제돼요. 이미 3명을 골랐다면 한 명을 해제해야 새로 고를 수 있어요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">로테이블 💕</p><p class="m-p">카드를 눌러 <b>마음에 든 상대</b>를 최대 3명까지 선택하세요.</p><span class="m-pill">선택한 상대 2/3명</span><div class="m-card sel"><div class="m-card__top">👨 3호 <span class="m-chip">ℹ️ 상세</span><span class="m-check on">✓</span></div><div class="m-sub">회사원 · 93년생 · 178cm · ENFP</div></div><div class="m-card"><div class="m-card__top">👨 5호 <span class="m-chip">ℹ️ 상세</span><span class="m-check hl">✓</span></div><div class="m-sub">디자이너 · 95년생 · 175cm · INFJ</div></div><div class="m-card sel"><div class="m-card__top">👨 8호 <span class="m-chip">ℹ️ 상세</span><span class="m-check on">✓</span></div><div class="m-sub">개발자 · 94년생 · 180cm · ISTP</div></div></div><div class="nav"><div class="on"><span>🏠</span>홈</div><div><span>❓</span>질문카드</div><div class=""><span>💝</span>매칭 결과</div><div><span>💌</span>어필</div></div></div></div><div class="down">▼</div><div class="step"><div class="step__t"><span class="no">3</span><span>홈에서 바꿨다면 <b>[매칭 선택 저장]</b> 버튼을 꼭 눌러요</span></div><div class="step__d">저장을 눌러야 선택이 반영돼요!</div><div class="phone"><div class="phone__bar"></div><div class="scr"><span class="m-pill" style="margin-top:0">선택한 상대 2/3명</span><div class="m-card sel"><div class="m-card__top">👨 3호 <span class="m-chip">ℹ️ 상세</span><span class="m-check on">✓</span></div></div><div class="m-card sel"><div class="m-card__top">👨 8호 <span class="m-chip">ℹ️ 상세</span><span class="m-check on">✓</span></div></div><div class="m-btn hl">매칭 선택 저장 (2/3)</div></div><div class="nav"><div class="on"><span>🏠</span>홈</div><div><span>❓</span>질문카드</div><div class=""><span>💝</span>매칭 결과</div><div><span>💌</span>어필</div></div></div></div><div class="down">▼</div><div class="step"><div class="step__t"><span class="no">4</span><span>끝나면 <b>[매칭 결과]</b> 탭에서 확인해요</span></div><div class="step__d">서로 선택했다면 연락처가 공개돼요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><div class="res"><div class="big">💘</div><h4>축하해요! 1명과 서로 통했어요</h4><p>연락처를 확인하고 먼저 연락해 보세요 📞</p><div class="num">010-1234-5678</div></div></div><div class="nav"><div class=""><span>🏠</span>홈</div><div><span>❓</span>질문카드</div><div class="on"><span>💝</span>매칭 결과</div><div><span>💌</span>어필</div></div></div></div></div>
        <div class="note"><div class="note__t">⚠️ 꼭 알아두세요</div>내가 선택한 상대에게는 <b>서로 매칭되지 않더라도 내 연락처가 공개될 수 있어요.</b> 신중하게 골라 주세요 🙏</div>
    <a class="jump jump--back" href="#sec-flow">↩ 전체 흐름으로 돌아가기</a></section><div class="note"><div class="note__t">💡 막히면 이렇게 해요</div>화면이 안 바뀌면 새로고침하고, 그래도 모르겠으면 <b>운영진에게 편하게 물어보세요.</b></div></section>
<a class="try" href="{{ route('public.demo') }}">👆 직접 해보기<small>실제 앱처럼 눌러 보는 체험 화면 (저장되지 않아요)</small></a>
    @endif

    <div class="foot">ROTABLE</div>
</div>
<script>
(function () {
    // 순서 바: 지금 보고 있는 단계 칩을 강조하고, 칩이 화면 밖이면 가로로 스크롤해 보이게 한다.
    var chips = Array.prototype.slice.call(document.querySelectorAll('#stepper a'));
    if (!chips.length || !('IntersectionObserver' in window)) { return; }
    var byId = {};
    chips.forEach(function (a) {
        var id = a.getAttribute('href').slice(1);
        var el = document.getElementById(id);
        if (el) { byId[id] = { a: a, el: el }; }
    });
    function setOn(id) {
        chips.forEach(function (a) { a.classList.toggle('on', a.getAttribute('href') === '#' + id); });
        var cur = byId[id] && byId[id].a;
        if (cur && cur.parentNode) {
            var row = cur.parentNode;
            row.scrollTo({ left: cur.offsetLeft - row.clientWidth / 2 + cur.clientWidth / 2, behavior: 'smooth' });
        }
    }
    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (e) { if (e.isIntersecting) { setOn(e.target.id); } });
    }, { rootMargin: '-90px 0px -60% 0px' });
    Object.keys(byId).forEach(function (id) { io.observe(byId[id].el); });
})();
</script>
</body>
</html>
