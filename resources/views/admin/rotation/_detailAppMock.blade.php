{{-- 상세페이지 "이렇게 진행돼요" — 실제 앱 화면을 HTML 로 그린 목업 (스크린샷 대신).
     - $mock : register | home | game | message | match | result (와인) · register | home | mbti | match | after | result | appeal (1:1)
     - $type : 'wine' | 'solo' (하단 메뉴 · 부제목이 달라짐)
     - 이미지 캡처(modern-screenshot) · 에디터(TinyMCE)를 위해 클래스 없이 인라인 스타일만 쓴다. 값은 모두 지어낸 예시.
     - 크기는 앱 화면 기준 px 에 $k 배율을 곱해 상세페이지 글자 크기에 맞춘다. --}}
@php
    $k  = 2.1;
    $px = fn (float $n): string => round($n * $k) . 'px';
    $isWine = ($type ?? 'wine') === 'wine';

    $nav = $isWine
        ? [['🏠', '홈'], ['💬', '메시지'], ['💝', '매칭하기'], ['📮', '요청'], ['🎮', '게임']]
        : [['🏠', '홈'], ['❓', '질문카드'], ['💝', '매칭 결과'], ['💌', '어필']];
    $navOn = [
        'wine' => ['home' => 0, 'message' => 1, 'match' => 2, 'result' => 2, 'game' => 4],
        'solo' => ['home' => 0, 'mbti' => 0, 'match' => 0, 'after' => 0, 'result' => 2, 'appeal' => 3],
    ][$isWine ? 'wine' : 'solo'][$mock] ?? null;

    $chip = fn (string $t, string $bg = '#e4e4e7', string $fg = '#52525b'): string
        => '<span style="display:inline-block; white-space:nowrap; padding:' . $px(1) . ' ' . $px(6) . '; border-radius:999px; font-size:' . $px(9) . '; line-height:1.3; font-weight:800; background:' . $bg . '; color:' . $fg . ';">' . $t . '</span>';
    $tags = fn (array $list): string
        => '<div style="display:flex; flex-wrap:nowrap; white-space:nowrap; margin-top:' . $px(5) . ';">' . implode('', array_map(
            fn ($t) => '<span style="flex:0 0 auto; margin:0 ' . $px(3) . ' ' . $px(3) . ' 0; padding:' . $px(1) . ' ' . $px(5) . '; border-radius:999px; border:1px solid #d4d4d8; background:#ffffff; font-size:' . $px(9) . '; line-height:1.3; font-weight:700; color:#3f3f46;">' . $t . '</span>',
            $list
        )) . '</div>';
    $check = fn (bool $on): string
        => '<span style="margin-left:auto; flex:0 0 auto; width:' . $px(18) . '; height:' . $px(18) . '; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:' . $px(10) . '; font-weight:900; line-height:1; '
           . ($on ? 'background:#b02a4a; border:1.5px solid #b02a4a; color:#ffffff;' : 'background:#ffffff; border:1.5px solid #d4d4d8; color:#ffffff;') . '">✓</span>';
    // 상대 카드: 호수 · 칩들 · 선택 체크 · 태그
    $person = function (string $no, array $tagList, array $chips = [], ?bool $checked = null, string $state = '') use ($px, $chip, $tags, $check): string {
        $ring = $state === 'sel' ? ' box-shadow:0 0 0 2px #b02a4a;' : '';
        $dim  = $state === 'dim' ? ' opacity:.45;' : '';
        return '<div style="border-radius:' . $px(11) . '; padding:' . $px(8) . ' ' . $px(9) . '; background:#fff1f2; border:1px solid #fecdd3; margin-bottom:' . $px(7) . ';' . $ring . $dim . '">'
            . '<div style="display:flex; align-items:center; white-space:nowrap; font-weight:800; font-size:' . $px(12) . '; line-height:1.3;">' . '<span style="margin-right:' . $px(4) . ';">👩 ' . $no . '</span>'
            . implode('', array_map(fn ($c) => '<span style="margin-right:' . $px(4) . ';">' . $c . '</span>', $chips))
            . ($checked === null ? '' : $check($checked)) . '</div>'
            . $tags($tagList) . '</div>';
    };
    $turn = fn (string $t): string
        => '<div style="display:inline-block; white-space:nowrap; align-self:flex-start; margin-bottom:' . $px(6) . '; padding:' . $px(3) . ' ' . $px(8) . '; border-radius:' . $px(7) . '; background:#b02a4a; color:#ffffff; font-weight:800; font-size:' . $px(10) . '; line-height:1.3;">' . $t . '</div>';
    $h1 = fn (string $t): string => '<div style="white-space:nowrap; font-size:' . $px(13) . '; font-weight:900; line-height:1.4; margin-bottom:' . $px(4) . ';">' . $t . '</div>';
    $sub = fn (string $t): string => '<div style="white-space:nowrap; font-size:' . $px(10) . '; color:#71717a; line-height:1.45; margin-bottom:' . $px(7) . ';">' . $t . '</div>';
    $tip = fn (string $t, string $bg = '#fffbeb', string $bd = '#fde68a', string $fg = '#92400e'): string
        => '<div style="border-radius:' . $px(11) . '; padding:' . $px(8) . ' ' . $px(9) . '; margin-bottom:' . $px(7) . '; background:' . $bg . '; border:1px solid ' . $bd . '; color:' . $fg . '; font-size:' . $px(9.5) . '; line-height:1.5;">' . $t . '</div>';
    $btn = fn (string $t, string $bg = '#b02a4a'): string
        => '<div style="margin-top:auto; white-space:nowrap; text-align:center; padding:' . $px(9) . ' 0; border-radius:' . $px(12) . '; background:' . $bg . '; color:#ffffff; font-weight:800; font-size:' . $px(11) . '; line-height:1.3;">' . $t . '</div>';
    $field = fn (string $label, string $value, bool $muted = false): string
        => '<div style="margin-bottom:' . $px(7) . ';"><div style="font-size:' . $px(9.5) . '; font-weight:800; color:#52525b; margin-bottom:' . $px(3) . ';">' . $label . '</div>'
           . '<div style="padding:' . $px(7) . ' ' . $px(9) . '; border-radius:' . $px(9) . '; background:#ffffff; border:1px solid #d4d4d8; font-size:' . $px(10.5) . '; font-weight:700; line-height:1.3; color:' . ($muted ? '#a1a1aa' : '#18181b') . ';">' . $value . '</div></div>';
    // 받은 메시지/어필 한 건. 메시지는 익명(🙈 익명의 상대), 어필은 보낸 사람 번호표가 보인다(👩 9호님의 어필).
    $msg = fn (string $icon, string $name, string $time, string $text, bool $new = false): string
        => '<div style="border-radius:' . $px(14) . '; padding:' . $px(9) . ' ' . $px(10) . '; margin-bottom:' . $px(7) . '; background:#fff1f2; border:1px solid #ffe4e6; font-size:' . $px(10) . '; line-height:1.5;">'
           . '<div style="display:flex; align-items:center; justify-content:space-between; white-space:nowrap;"><span style="display:flex; align-items:center; font-weight:800; font-size:' . $px(11) . ';">' . $icon . '&nbsp;' . $name
           . ($new ? '<span style="margin-left:' . $px(5) . '; padding:' . $px(1) . ' ' . $px(5) . '; border-radius:999px; background:#b02a4a; color:#ffffff; font-size:' . $px(8.5) . '; font-weight:800; line-height:1.3;">NEW</span>' : '')
           . '</span><span style="color:#9ca3af; font-weight:500; font-size:' . $px(8.5) . ';">' . $time . '</span></div>'
           . '<div style="margin-top:' . $px(5) . '; color:#374151;">' . $text . '</div></div>';
    // 섹션 제목 줄 (오른쪽에 남은 횟수 알약)
    $secHead = fn (string $t, string $badge = ''): string
        => '<div style="display:flex; align-items:center; justify-content:space-between; white-space:nowrap; margin-top:' . $px(3) . ';"><div style="font-size:' . $px(12) . '; font-weight:900; line-height:1.4;">' . $t . '</div>'
           . ($badge === '' ? '' : '<span style="padding:' . $px(2) . ' ' . $px(7) . '; border-radius:999px; background:#ffe4ea; color:#b02a4a; font-size:' . $px(8.5) . '; font-weight:800; line-height:1.3;">' . $badge . '</span>') . '</div>';
    $tabs = fn (string $a, string $b): string
        => '<div style="display:flex; padding:' . $px(3) . '; margin-bottom:' . $px(7) . '; border-radius:' . $px(10) . '; background:#e4e4e7; font-weight:800; font-size:' . $px(10) . '; line-height:1.3; text-align:center;">'
           . '<span style="flex:1; padding:' . $px(5) . ' 0; border-radius:' . $px(8) . '; background:#ffffff; color:#b30f66;">' . $a . '</span><span style="flex:1; padding:' . $px(5) . ' 0; color:#71717a;">' . $b . '</span></div>';
    $hero = fn (string $t, string $s): string
        => '<div style="border-radius:' . $px(16) . '; padding:' . $px(14) . ' ' . $px(10) . '; margin-bottom:' . $px(7) . '; text-align:center; color:#ffffff; background:linear-gradient(135deg,#ff6b9a,#ff5a6e);">'
           . '<div style="font-size:' . $px(20) . '; line-height:1.2;">💕</div><div style="font-size:' . $px(13) . '; font-weight:900; line-height:1.4; margin-top:' . $px(3) . ';">' . $t . '</div>'
           . '<div style="display:inline-block; margin-top:' . $px(6) . '; padding:' . $px(4) . ' ' . $px(10) . '; border-radius:999px; background:rgba(255,255,255,.22); font-weight:800; font-size:' . $px(10) . '; line-height:1.3;">' . $s . '</div></div>';
    $okLine = fn (string $t): string
        => '<div style="border-radius:' . $px(12) . '; padding:' . $px(10) . '; margin-bottom:' . $px(7) . '; text-align:center; background:#fff1f2; border:1px solid #fecdd3; color:#e11d48; font-weight:800; font-size:' . $px(10.5) . '; line-height:1.4;">' . $t . '</div>';
    $phoneRow = fn (string $t): string
        => '<div style="display:flex; align-items:center; margin-bottom:' . $px(7) . '; padding:' . $px(7) . ' ' . $px(8) . '; border-radius:' . $px(9) . '; background:#ffffff; border:1px solid #fecdd3; color:#e11d48; font-weight:900; font-size:' . $px(12) . '; line-height:1.4;">📞&nbsp;'
           . '<span><span style="display:block; font-size:' . $px(8) . '; color:#fb7185; font-weight:700;">서로 선택했어요! 먼저 연락해요</span>' . $t . '</span></div>';
    $votes = fn (string $label, string $n): string
        => '<div style="display:flex; align-items:center; padding:' . $px(8) . ' ' . $px(9) . '; border-radius:' . $px(11) . '; background:#ffffff; border:1px solid #e4e4e7; font-size:' . $px(10) . '; line-height:1.4;">⭐&nbsp;<span><span style="display:block; color:#71717a;">' . $label . '</span><b style="color:#b02a4a; font-size:' . $px(13) . ';">' . $n . '</b></span></div>';

    $sub1 = $isWine ? '로테이블 와인파티' : '5회차 1:1 소개팅';
    $meChip = $mock === 'register' ? '' : '<span style="padding:' . $px(3) . ' ' . $px(8) . '; border-radius:999px; background:#e0f2fe; color:#0369a1; font-weight:800; font-size:' . $px(10) . '; line-height:1.3;">🙋‍♂️ 3호</span>';
@endphp
<div style="border-radius:{{ $px(32) }}; padding:{{ $px(8) }}; background:#18181b; box-sizing:border-box;">
    <div style="position:relative; height:{{ $px(400) }}; border-radius:{{ $px(25) }}; overflow:hidden; background:#f7f7f9; display:flex; flex-direction:column; line-height:1.45; color:#18181b; text-align:left;">
        {{-- 상단 바 --}}
        <div style="display:flex; align-items:center; justify-content:space-between; padding:{{ $px(12) }} {{ $px(12) }} {{ $px(10) }}; background:#ffffff; border-radius:0 0 {{ $px(16) }} {{ $px(16) }}; box-shadow:0 4px 10px -8px rgba(207,47,76,.5);">
            <div>
                <div style="font-size:{{ $px(13) }}; font-weight:900; color:#b30f66; line-height:1.3;">Rotable</div>
                <div style="font-size:{{ $px(9) }}; color:#71717a; font-weight:700; line-height:1.3;">{{ $sub1 }}</div>
            </div>
            {!! $meChip !!}
        </div>
        {{-- 본문 --}}
        <div style="flex:1; overflow:hidden; padding:{{ $px(10) }}; display:flex; flex-direction:column;">
            @switch($mock)
                @case('register')
                    {!! $h1('📝 입장등록') !!}
                    {!! $sub('QR을 찍으면 이 화면이 열려요') !!}
                    {!! $field('번호표', '3') !!}
                    {!! $field('핸드폰 번호', '010-0000-0000') !!}
                    {!! $field('비밀번호 (로그인할 때 필요해요)', '● ● ● ●') !!}
                    <div style="display:flex; margin-bottom:{{ $px(7) }};">
                        <span style="flex:1; text-align:center; padding:{{ $px(7) }} 0; margin-right:{{ $px(6) }}; border-radius:{{ $px(9) }}; background:#e0f2fe; border:1.5px solid #0369a1; color:#0369a1; font-weight:900; font-size:{{ $px(11) }}; line-height:1.3;">남</span>
                        <span style="flex:1; text-align:center; padding:{{ $px(7) }} 0; border-radius:{{ $px(9) }}; background:#ffffff; border:1px solid #d4d4d8; color:#a1a1aa; font-weight:800; font-size:{{ $px(11) }}; line-height:1.3;">여</span>
                    </div>
                    {!! $field('직업 · 키 · MBTI', '회사원 · 178cm · ENFP', true) !!}
                    {!! $btn('입장하기') !!}
                    @break

                @case('home')
                    @if ($isWine)
                        {!! $h1('로테이션 기록표 👋') !!}
                        {!! $sub('💌 전달로 익명 메시지를 보내요') !!}
                        {!! $turn('2번째 · 2번 테이블') !!}
                        {!! $person('5호', ['승무원', '94년생', '168cm'], [$chip('ℹ️ 상세'), $chip('💌 전달', '#b02a4a', '#ffffff')]) !!}
                        {!! $person('10호', ['유치원교사', '92년생', '160cm'], [$chip('ℹ️ 상세'), $chip('💌 전달', '#b02a4a', '#ffffff')]) !!}
                        {!! $turn('1번째 · 1번 테이블') !!}
                        {!! $person('2호', ['사진작가', '93년생', '156cm'], [$chip('ℹ️ 상세'), $chip('💌 전달', '#b02a4a', '#ffffff')]) !!}
                    @else
                        {!! $h1('로테이션 기록표 👋') !!}
                        {!! $sub('만난 상대 카드를 눌러 선택해요') !!}
                        {!! $turn('3번째 로테이션') !!}
                        {!! $person('7호', ['회사원', '95년생', '163cm', 'INFJ'], [$chip('ℹ️ 상세'), $chip('🔮 MBTI 케미', '#fce7f3', '#be185d')], false) !!}
                        {!! $turn('2번째 로테이션') !!}
                        {!! $person('4호', ['디자이너', '94년생', '165cm', 'ENFP'], [$chip('ℹ️ 상세'), $chip('🔮 MBTI 케미', '#fce7f3', '#be185d')], false) !!}
                        {!! $turn('1번째 로테이션') !!}
                        {!! $person('9호', ['간호사', '96년생', '167cm', 'ESTJ'], [$chip('ℹ️ 상세'), $chip('🔮 MBTI 케미', '#fce7f3', '#be185d')], false) !!}
                    @endif
                    @break

                @case('game')
                    @php
                        $gameRow = fn (string $emoji, string $t, string $d, string $bd, string $bg): string
                            => '<div style="display:flex; align-items:center; margin-bottom:' . $px(7) . '; padding:' . $px(9) . '; border-radius:' . $px(13) . '; border:1.5px solid ' . $bd . '; background:' . $bg . ';">'
                               . '<span style="flex:0 0 auto; width:' . $px(32) . '; height:' . $px(32) . '; margin-right:' . $px(8) . '; border-radius:' . $px(9) . '; background:#ffffff; display:flex; align-items:center; justify-content:center; font-size:' . $px(17) . '; line-height:1;">' . $emoji . '</span>'
                               . '<span><span style="display:block; font-size:' . $px(11.5) . '; font-weight:900; line-height:1.3;">' . $t . '</span><span style="display:block; font-size:' . $px(9) . '; color:#52525b; line-height:1.3;">' . $d . '</span></span></div>';
                    @endphp
                    {!! $h1('🎮 게임하기') !!}
                    {!! $sub('테이블에서 함께 즐길 게임을 골라보세요.') !!}
                    {!! $gameRow('🙋', 'Yes or No', '익명 예/아니오 투표', '#e9d5ff', '#faf5ff') !!}
                    {!! $gameRow('🍯', '순한맛 이미지게임', '첫인상 지목 몸풀기', '#fde68a', '#fefce8') !!}
                    {!! $gameRow('🌶️', '매운맛 이미지게임', '아찔하고 솔직하게', '#fbcfe8', '#fdf2f8') !!}
                    {!! $gameRow('⚖️', '밸런스 게임', 'A vs B 취향 알기', '#bae6fd', '#f0f9ff') !!}
                    @break

                @case('message')
                    {!! $h1('메시지함 💌') !!}
                    {!! $tabs('받은 메시지', '보낸 메시지') !!}
                    {!! $msg('🙈', '익명의 상대', '21:42', '더 얘기하고 싶어요!', true) !!}
                    {!! $msg('🙈', '익명의 상대', '21:30', '2차 가세요?') !!}
                    {!! $msg('🙈', '익명의 상대', '21:12', '맘에 드시는 분 있으세요?') !!}
                    @break

                @case('mbti')
                    {!! $h1('🔮 MBTI 케미') !!}
                    {!! $sub('나 · ENFP 💗 7호 · INFJ') !!}
                    <div style="border-radius:{{ $px(14) }}; padding:{{ $px(12) }}; margin-bottom:{{ $px(7) }}; text-align:center; background:#fff5f6; border:1px solid #fecdd3;">
                        <div style="font-size:{{ $px(10) }}; color:#71717a;">MBTI 궁합 점수</div>
                        <div style="font-size:{{ $px(26) }}; font-weight:900; color:#b02a4a; line-height:1.2;">87<span style="font-size:{{ $px(12) }}; color:#71717a;"> / 100점</span></div>
                        <div style="font-size:{{ $px(10) }}; color:#3f3f46; line-height:1.45;">편하고 은근히 설레는 조합 😊</div>
                    </div>
                    {!! $tip('<b>👍 좋은 점</b><br>든든하게 들어 주는 연인', '#ffffff', '#e4e4e7', '#18181b') !!}
                    {!! $tip('<b>✌️ 아쉬운 점</b><br>연락 빈도는 맞춰 가요', '#ffffff', '#e4e4e7', '#18181b') !!}
                    @break

                @case('match')
                    @if ($isWine)
                        {!! $h1('매칭하기 💝') !!}
                        {!! $sub('서로 선택하면 매칭이에요! 💘') !!}
                        {!! $tip('💘 서로 선택해야 연락처가 공개돼요<br>⭐ 받은 표 수도 알려 드려요') !!}
                        {!! $person('1호', ['미용사', '91년생', '173cm'], [$chip('ℹ️ 상세')], true, 'sel') !!}
                        {!! $person('10호', ['유치원교사', '92년생', '160cm'], [$chip('ℹ️ 상세')], true, 'sel') !!}
                        {!! $person('3호', ['디자이너', '89년생'], [$chip('ℹ️ 상세')], false, 'dim') !!}
                        {!! $btn('매칭 저장 (2/3)') !!}
                    @else
                        {!! $h1('로테이션 기록표 👋') !!}
                        {!! $sub('최대 3명 선택 · 수정 가능 💘') !!}
                        {!! $person('7호', ['회사원', '95년생', '163cm', 'INFJ'], [$chip('ℹ️ 상세')], true, 'sel') !!}
                        {!! $person('4호', ['디자이너', '94년생', '165cm', 'ENFP'], [$chip('ℹ️ 상세')], true, 'sel') !!}
                        {!! $person('9호', ['간호사', '96년생', '167cm', 'ESTJ'], [$chip('ℹ️ 상세')], false) !!}
                        {!! $btn('매칭 선택 저장 (2/3)') !!}
                    @endif
                    @break

                @case('after')
                    {!! $tip('<b>☕ 애프터 신청이 열렸어요</b><br>마지막 로테이션이에요<br>만난 상대 중 <b>딱 1명</b>만 선택!') !!}
                    {!! $person('7호', ['회사원', '95년생', '163cm'], [$chip('ℹ️ 상세'), $chip('☕ 애프터', '#fef3c7', '#b45309')]) !!}
                    <div style="border-radius:{{ $px(14) }}; padding:{{ $px(14) }} {{ $px(10) }}; text-align:center; background:linear-gradient(135deg,#fff1f2,#fdf2f8); border:1px solid #fecdd3;">
                        <div style="font-size:{{ $px(20) }}; line-height:1.2;">☕💘</div>
                        <div style="color:#e11d48; font-weight:900; font-size:{{ $px(12) }}; line-height:1.4;">7호님과<br>서로 애프터를 선택했어요!</div>
                        <div style="display:inline-block; margin-top:{{ $px(8) }}; padding:{{ $px(6) }} {{ $px(14) }}; border-radius:{{ $px(10) }}; background:#ffffff; color:#e11d48; font-weight:900; font-size:{{ $px(14) }}; line-height:1.3;">010-0000-0000</div>
                    </div>
                    @break

                @case('result')
                    @if ($isWine)
                        {!! $hero('매칭 결과가 나왔어요!', '🥂 3커플이 탄생했어요') !!}
                        {!! $okLine('💘 1명과 서로 통했어요') !!}
                        {!! $person('1호', ['미용사', '91년생', '173cm'], [$chip('📞 매칭 성공', '#fb7185', '#ffffff')]) !!}
                        {!! $phoneRow('010-0000-0000') !!}
                        {!! $votes('나를 선택해 준 사람', '4명') !!}
                    @else
                        {!! $hero('매칭 결과가 나왔어요!', '4커플이 탄생했어요') !!}
                        {!! $okLine('💘 1명과 서로 통했어요') !!}
                        {!! $person('7호', ['회사원', '95년생', '163cm'], [$chip('📞 매칭 성공', '#fb7185', '#ffffff')]) !!}
                        {!! $phoneRow('010-0000-0000') !!}
                        {!! $votes('나를 선택해 준 분', '2명') !!}
                    @endif
                    @break

                @case('appeal')
                    {!! $h1('어필 💌') !!}
                    {!! $sub('내 번호표가 함께 보여요') !!}
                    {!! $tabs('받은 어필', '보낸 어필') !!}
                    {!! $msg('👩', '9호님의 어필', '방금', '오늘 즐거웠어요!<br>010-0000-0000 :)', true) !!}
                    {!! $secHead('어필 보내기', '남은 횟수 1/1회') !!}
                    {!! $sub('매칭 안 된 상대에게 딱 한 번') !!}
                    {!! $person('4호', ['디자이너', '94년생', '165cm'], [$chip('ℹ️ 상세'), $chip('💌 전달', '#b02a4a', '#ffffff')]) !!}
                    @break
            @endswitch
        </div>
        {{-- 하단 메뉴 (로그인 후 화면만) --}}
        @if ($mock !== 'register')
            <div style="display:flex; background:#ffffff; border-top:1.5px solid #fbcfe8; border-radius:{{ $px(16) }} {{ $px(16) }} 0 0;">
                @foreach ($nav as $i => $item)
                    <div style="flex:1; text-align:center; padding:{{ $px(6) }} 0 {{ $px(7) }}; font-size:{{ $px(9) }}; line-height:1.3; font-weight:{{ $navOn === $i ? 900 : 700 }}; color:{{ $navOn === $i ? '#cf2f4c' : '#a1a1aa' }};">
                        <div style="font-size:{{ $px(14) }}; line-height:1.2;">{{ $item[0] }}</div>{{ $item[1] }}
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
