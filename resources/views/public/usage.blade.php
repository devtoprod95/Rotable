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

        .brand { display:flex; align-items:center; gap:8px; font-weight:800; font-size:1.15rem; }
        .brand img { height:1.6em; width:auto; }
        .lead  { margin:6px 0 18px; font-size:15px; color:#6b7280; }

        /* ── 구역(섹션) ── */
        .sec { margin-bottom:34px; border-radius:24px; overflow:hidden; background:#fff; box-shadow:0 10px 28px -14px rgba(0,0,0,.35); border:3px solid var(--c); }
        .sec--pink  { --c:#de4a63; --c-d:#cf2f4c; --c-bg:#fff1f3; --c-lt:#fecdd3; }
        .sec--amber { --c:#f59e0b; --c-d:#d97706; --c-bg:#fffbeb; --c-lt:#fde68a; }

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

        .foot { text-align:center; font-size:13px; font-weight:800; letter-spacing:2px; color:#9ca3af; margin-top:8px; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="brand"><img src="{{ asset('images/logo.png') }}" alt="ROTABLE"> 로테이블 사용법 안내</div>

    @if ($type === 'wine')
        <p class="lead">🥂 와인파티에서 <b>마음에 든 상대를 고르는 방법</b>이에요. 순서대로 따라 해 보세요!</p>

    <section class="sec sec--pink">
        <div class="sec__head"><div class="ico">💘</div><h2>매칭 선택</h2><div class="sub">마음에 든 상대를 고르는 투표</div></div>
        <div class="what"><div class="what__q">❓ 매칭 선택이 뭔가요?</div><div class="what__a">오늘 만난 분들 중 <b>마음에 든 상대를 최대 3명</b>까지 고르는 거예요. <b>서로 골랐다면 매칭 성공!</b> 💕</div></div>
        <div class="facts"><div class="fact"><div class="fact__k">몇 명?</div><div class="fact__v">최대 3명</div></div><div class="fact"><div class="fact__k">언제?</div><div class="fact__v">로테이션이 끝난 뒤</div></div><div class="fact"><div class="fact__k">바꿀 수 있나요?</div><div class="fact__v">⭕ 다음 날 오전 9시 전까지</div></div><div class="fact"><div class="fact__k">결과는?</div><div class="fact__v">다음 날 오전 9시 이후</div></div></div>
        <div class="steps"><div class="step"><div class="step__t"><span class="no">1</span><span>아래 <b>[매칭하기]</b> 탭을 눌러요</span></div><div class="step__d">로테이션이 끝나고 운영진이 시작하면 열려요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">로테이블 🥂</p><p class="m-p">로테이션이 모두 끝나면 <b>매칭하기</b> 탭이 열려요.</p></div><div class="nav"><div class="on"><span>🏠</span>홈</div><div class=""><span>💬</span>메시지</div><div class="hl"><span>💝</span>매칭하기</div><div class=""><span>📮</span>요청</div></div></div></div><div class="down">▼</div><div class="step"><div class="step__t"><span class="no">2</span><span>마음에 든 상대 카드를 눌러요</span></div><div class="step__d">누르면 ✓ 체크, 다시 누르면 해제돼요. (최대 3명)</div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">매칭하기 💝</p><p class="m-p">마음에 든 상대를 최대 3명까지 선택하세요.</p><div class="m-card sel"><div class="m-card__top">👨 3호 <span class="m-chip">ℹ️ 상세</span><span class="m-check on">✓</span></div><div class="m-sub">회사원 · 93년생 · 178cm · ENFP</div></div><div class="m-card"><div class="m-card__top">👨 5호 <span class="m-chip">ℹ️ 상세</span><span class="m-check hl">✓</span></div><div class="m-sub">디자이너 · 95년생 · 175cm · INFJ</div></div><div class="m-card sel"><div class="m-card__top">👨 8호 <span class="m-chip">ℹ️ 상세</span><span class="m-check on">✓</span></div><div class="m-sub">개발자 · 94년생 · 180cm · ISTP</div></div></div></div></div><div class="down">▼</div><div class="step"><div class="step__t"><span class="no">3</span><span>아래 <b>[매칭 저장]</b> 버튼을 꼭 눌러요</span></div><div class="step__d">저장을 눌러야 선택이 반영돼요!</div><div class="phone"><div class="phone__bar"></div><div class="scr"><div class="m-card sel"><div class="m-card__top">👨 3호 <span class="m-chip">ℹ️ 상세</span><span class="m-check on">✓</span></div></div><div class="m-card sel"><div class="m-card__top">👨 8호 <span class="m-chip">ℹ️ 상세</span><span class="m-check on">✓</span></div></div><div class="m-btn hl">매칭 저장 (2/3)</div></div><div class="nav"><div class=""><span>🏠</span>홈</div><div class=""><span>💬</span>메시지</div><div class="on"><span>💝</span>매칭하기</div><div class=""><span>📮</span>요청</div></div></div></div><div class="down">▼</div><div class="step"><div class="step__t"><span class="no">4</span><span>다음 날 오전 9시 이후 <b>[매칭하기]</b> 탭에서 확인해요</span></div><div class="step__d">서로 선택했다면 연락처가 공개돼요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><div class="res"><div class="big">💘</div><h4>축하해요! 1명과 서로 통했어요</h4><p>연락처를 확인하고 먼저 연락해 보세요 📞</p><div class="num">010-1234-5678</div></div></div><div class="nav"><div class=""><span>🏠</span>홈</div><div class=""><span>💬</span>메시지</div><div class="on"><span>💝</span>매칭하기</div><div class=""><span>📮</span>요청</div></div></div></div></div>
        <div class="note"><div class="note__t">⚠️ 꼭 알아두세요</div><b>서로(쌍방) 선택한 상대</b>와만 매칭되고 연락처가 공개돼요. 매칭이 안 돼도 <b>나를 선택한 사람 수</b>는 볼 수 있어요 ⭐</div>
    </section>
    @else
        <p class="lead">💬 1:1 소개팅에는 <b>두 가지 선택</b>이 있어요. 이름이 비슷하지만 <b>서로 달라요!</b></p>
        <div class="pick">
            <a href="#sec-after" class="sec--amber"><div class="ico">☕</div><div class="t">애프터 선택</div><div class="d">끝나고 커피·식사를<br>같이할 <b>딱 1명</b></div><div class="go">누르면 이동 ▼</div></a>
            <a href="#sec-match" class="sec--pink"><div class="ico">💘</div><div class="t">매칭 선택</div><div class="d">마음에 든 상대<br><b>최대 3명</b></div><div class="go">누르면 이동 ▼</div></a>
        </div>

    <section class="sec sec--amber" id="sec-after">
        <div class="sec__head"><div class="ico">☕</div><h2>애프터 선택</h2><div class="sub">끝나고 같이 커피·식사할 딱 1명</div></div>
        <div class="what"><div class="what__q">❓ 애프터 선택이 뭔가요?</div><div class="what__a">소개팅이 끝나고 <b>커피나 식사를 함께하고 싶은 딱 1명</b>을 고르는 거예요. <b>서로 골랐을 때만</b> 번호가 공개돼요 ☕</div></div>
        <div class="facts"><div class="fact"><div class="fact__k">몇 명?</div><div class="fact__v">딱 1명</div></div><div class="fact"><div class="fact__k">언제?</div><div class="fact__v">마지막 로테이션</div></div><div class="fact"><div class="fact__k">바꿀 수 있나요?</div><div class="fact__v">❌ 한 번 확정하면 불가</div></div><div class="fact"><div class="fact__k">번호 공개</div><div class="fact__v">서로 선택했을 때만</div></div></div>
        <div class="steps"><div class="step"><div class="step__t"><span class="no">1</span><span>상대 카드의 <b>[☕ 애프터]</b> 버튼을 눌러요</span></div><div class="step__d">마지막 로테이션이 되면 카드에 버튼이 생겨요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><div class="m-tip"><b>☕ 애프터 신청이 열렸어요</b><br>만난 상대 카드의 ☕ 애프터 버튼으로 <b>딱 1명</b>만 선택할 수 있어요.</div><div class="m-card"><div class="m-card__top">👨 3호 <span class="m-chip">ℹ️ 상세</span><span class="m-chip amber hl" style="margin-left:auto;">☕ 애프터</span></div><div class="m-sub">회사원 · 93년생 · 178cm · ENFP</div></div><div class="m-card"><div class="m-card__top">👨 5호 <span class="m-chip">ℹ️ 상세</span><span class="m-chip amber" style="margin-left:auto;">☕ 애프터</span></div><div class="m-sub">디자이너 · 95년생 · 175cm · INFJ</div></div></div></div></div><div class="down">▼</div><div class="step"><div class="step__t"><span class="no">2</span><span>확인 창에서 <b>[확정하기]</b>를 눌러요</span></div><div class="step__d">신중하게! 확정하면 바꿀 수 없어요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><div class="dim"><div class="modal"><div class="big">☕</div><h4>3호님께 애프터를 신청할까요?</h4><p>애프터는 <b>딱 1명</b>만 선택할 수 있고,<br><b>한 번 선택하면 바꿀 수 없어요.</b><br>서로 선택한 경우에만 번호가 공개돼요.</p><div class="r2"><div class="cancel">취소</div><div class="ok hl">확정하기</div></div></div></div></div></div></div><div class="down">▼</div><div class="step"><div class="step__t"><span class="no">3</span><span>운영진이 발표하면 <b>홈</b>에서 결과를 확인해요</span></div><div class="step__d">서로 선택했다면 번호가 나와요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><div class="res"><div class="big">☕💘</div><h4>3호님과 서로 애프터를 선택했어요!</h4><p>먼저 연락해서 식사나 카페에 함께 가보세요 ☕🍽️</p><div class="num">010-1234-5678</div></div></div></div></div></div>
        <div class="note"><div class="note__t">⚠️ 꼭 알아두세요</div>애프터는 <b>매칭 선택과 별개</b>예요. 커피나 식사를 <b>함께할 상대가 있을 때만</b> 선택해 주세요. 서로 선택하지 않으면 번호는 공개되지 않아요.</div>
    </section>

    <section class="sec sec--pink" id="sec-match">
        <div class="sec__head"><div class="ico">💘</div><h2>매칭 선택</h2><div class="sub">마음에 든 상대를 고르는 투표</div></div>
        <div class="what"><div class="what__q">❓ 매칭 선택이 뭔가요?</div><div class="what__a">오늘 만난 분들 중 <b>마음에 든 상대를 최대 3명</b>까지 고르는 거예요. <b>서로 골랐다면 매칭 성공!</b> 💕</div></div>
        <div class="facts"><div class="fact"><div class="fact__k">몇 명?</div><div class="fact__v">최대 3명</div></div><div class="fact"><div class="fact__k">언제?</div><div class="fact__v">로테이션 중 홈에서</div></div><div class="fact"><div class="fact__k">바꿀 수 있나요?</div><div class="fact__v">⭕ 종료 전까지 자유롭게</div></div><div class="fact"><div class="fact__k">결과는?</div><div class="fact__v">[매칭 결과] 탭</div></div></div>
        <div class="steps"><div class="step"><div class="step__t"><span class="no">1</span><span><b>홈</b>에서 마음에 든 상대 카드를 눌러요</span></div><div class="step__d">누르면 ✓ 체크, 다시 누르면 해제돼요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><p class="m-h">로테이블 💕</p><p class="m-p">카드를 눌러 <b>마음에 든 상대</b>를 최대 3명까지 선택하세요.</p><span class="m-pill">선택한 상대 2/3명</span><div class="m-card sel"><div class="m-card__top">👨 3호 <span class="m-chip">ℹ️ 상세</span><span class="m-check on">✓</span></div><div class="m-sub">회사원 · 93년생 · 178cm · ENFP</div></div><div class="m-card"><div class="m-card__top">👨 5호 <span class="m-chip">ℹ️ 상세</span><span class="m-check hl">✓</span></div><div class="m-sub">디자이너 · 95년생 · 175cm · INFJ</div></div><div class="m-card sel"><div class="m-card__top">👨 8호 <span class="m-chip">ℹ️ 상세</span><span class="m-check on">✓</span></div><div class="m-sub">개발자 · 94년생 · 180cm · ISTP</div></div></div><div class="nav"><div class="on"><span>🏠</span>홈</div><div><span>❓</span>질문카드</div><div class=""><span>💝</span>매칭 결과</div></div></div></div><div class="down">▼</div><div class="step"><div class="step__t"><span class="no">2</span><span>아래 <b>[매칭 선택 저장]</b> 버튼을 꼭 눌러요</span></div><div class="step__d">저장을 눌러야 선택이 반영돼요!</div><div class="phone"><div class="phone__bar"></div><div class="scr"><span class="m-pill" style="margin-top:0">선택한 상대 2/3명</span><div class="m-card sel"><div class="m-card__top">👨 3호 <span class="m-chip">ℹ️ 상세</span><span class="m-check on">✓</span></div></div><div class="m-card sel"><div class="m-card__top">👨 8호 <span class="m-chip">ℹ️ 상세</span><span class="m-check on">✓</span></div></div><div class="m-btn hl">매칭 선택 저장 (2/3)</div></div><div class="nav"><div class="on"><span>🏠</span>홈</div><div><span>❓</span>질문카드</div><div class=""><span>💝</span>매칭 결과</div></div></div></div><div class="down">▼</div><div class="step"><div class="step__t"><span class="no">3</span><span>끝나면 <b>[매칭 결과]</b> 탭에서 확인해요</span></div><div class="step__d">서로 선택했다면 연락처가 공개돼요.</div><div class="phone"><div class="phone__bar"></div><div class="scr"><div class="res"><div class="big">💘</div><h4>축하해요! 1명과 서로 통했어요</h4><p>연락처를 확인하고 먼저 연락해 보세요 📞</p><div class="num">010-1234-5678</div></div></div><div class="nav"><div class=""><span>🏠</span>홈</div><div><span>❓</span>질문카드</div><div class="on"><span>💝</span>매칭 결과</div></div></div></div></div>
        <div class="note"><div class="note__t">⚠️ 꼭 알아두세요</div>내가 선택한 상대에게는 <b>서로 매칭되지 않더라도 내 연락처가 공개될 수 있어요.</b> 신중하게 골라 주세요 🙏</div>
    </section>
    @endif

    <div class="foot">ROTABLE</div>
</div>
</body>
</html>
