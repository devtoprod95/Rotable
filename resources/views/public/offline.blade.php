{{--
    오프라인 로테이블 소개 공개 페이지 (/public/offline, 비인증).
    online.rotable.kr 랜딩과 같은 구성 · 색(brand 분홍 #ff2d8a · 코랄)으로 오프라인 서비스를 소개한다.
    컨트롤러(PublicOfflineController@index)에서 받는 값:
    - $schedules : OfflineIntroService::upcoming() — 예정 행사 + 라인업(나이대 · 직업 · 키 · 매력, 이름 · 연락처 없음) + 남/여 평균 나이 · 키(avg)
    - $totals    : 종료 행사 누적 통계와 명단 이미지에 쓰는 보정 성공률 및 환산 매칭 수
    - $platforms : 유형별 신청 플랫폼 링크 (config/promo.php)
    - $images    : 현장 사진 · 후기 이미지 주소
    라이브러리(CDN): Pretendard(글꼴), Swiper(사진 · 화면 · 후기 슬라이드), AOS(스크롤 등장 효과)
--}}
@php
    $sections = [
        'schedule' => '일정 · 라인업',
        'programs' => '프로그램',
        'screens'  => '서비스 화면',
        'games'    => '미니게임',
        'guide'    => '사용법',
        'safety'   => '참여 조건',
        'reviews'  => '후기',
        'faq'      => 'FAQ',
    ];

    $programs = [
        'one'  => [
            'title'  => '1:1 로테이션 소개팅',
            'emoji'  => '💘',
            'body'   => '테이블마다 한 쌍씩 앉아, 정해진 시간마다 자리를 옮기며 여러 이성과 차례로 1:1 대화를 나눠요. 한 분과 약 10~15분씩 이야기하고, 다과와 음료가 준비돼요.',
            'photos' => $images['solo'],
            'flow'   => [
                ['QR로 입장등록', '현장 QR을 찍고 번호표 · 간단한 프로필을 적어요'],
                ['1:1 로테이션 대화', '턴마다 상대가 바뀌어요. 대화 시간과 로테이션 횟수는 그날 인원에 따라 조정돼요'],
                ['매칭 선택 (최대 3명)', '마음에 든 상대 카드를 눌러 고르고 저장해요. 끝나기 전까지 바꿀 수 있어요. 내가 고른 분께는 매칭이 안 돼도 내 연락처가 공개될 수 있어요'],
                ['애프터 선택 (딱 1명)', '마지막 로테이션에 만난 상대 중 커피 · 식사할 1명을 확정해요'],
                ['퇴실 후 10분 안에 결과', '서로 고르면 매칭 성사! 매칭이 안 돼도 나를 고른 분의 연락처를 받을 수 있고, 받은 표 수도 알려 드려요'],
                ['어필 한 번 더', '이어지지 않은 상대에게 번호표가 보이는 메시지를 딱 한 번 보낼 수 있어요'],
            ],
            'usage'  => route('public.usage', ['type' => 'solo']),
        ],
        'wine' => [
            'title'  => '와인파티',
            'emoji'  => '🍷',
            'body'   => '와인 · 핑거푸드 무제한과 함께 3:3 · 4:4 테이블에서 단체로 대화하고, 턴마다 남자가 한 칸씩 테이블을 옮기며 여러 분과 어울려요. 억지 게임 없이 대화에 집중하는 자리예요.',
            'photos' => $images['wine'],
            'flow'   => [
                ['QR로 입장등록', '현장 QR을 찍고 번호표 · 간단한 프로필을 적어요'],
                ['테이블 로테이션', '여자는 자리 고정, 남자가 한 칸씩 이동해요. 테이블은 성비를 맞춰 배정하고 당일 상황에 따라 3:2 등으로 조정될 수 있어요'],
                ['미니게임 · 익명 메시지', '테이블 게임으로 어색함을 풀고, 마음에 든 분께 익명 메시지를 보내요'],
                ['매칭하기 (최대 3명)', '로테이션이 끝나면 마음에 든 분을 비밀로 골라요'],
                ['2차 자유 대화 (~00:00)', '마음에 드는 분과 자유롭게 앉아 더 이야기해요. 참석은 자율이고 추가 비용은 없어요'],
                ['다음 날 오전 결과 발표', '서로 선택했다면 매칭 성사! 매칭된 상대에게만 공유되고, 받은 표 수도 알려 드려요'],
            ],
            'usage'  => route('public.usage', ['type' => 'wine']),
        ],
    ];

    $games = [
        ['emoji' => '🙋', 'title' => 'Yes or No',       'body' => '같은 테이블끼리 익명으로 예 / 아니오 투표! 결과가 실시간으로 모여요.', 'spice' => 2],
        ['emoji' => '🍯', 'title' => '순한맛 이미지게임', 'body' => '"~한 사람?" 질문에 어울리는 분을 다 같이 지목하며 첫인상을 확인해요.', 'spice' => 1],
        ['emoji' => '🌶️', 'title' => '매운맛 이미지게임', 'body' => '조금 더 아찔하고 솔직한 질문으로 분위기를 확 달궈요.', 'spice' => 3],
        ['emoji' => '⚖️', 'title' => '밸런스 게임',      'body' => 'A vs B 둘 중 하나! 서로의 연애관과 취향을 알아봐요.', 'spice' => 2],
    ];

    $worries = [
        ['q' => '혼자 가도 어색하지 않을까요?',   'a' => '대부분 혼자 오세요. 진행자가 처음부터 끝까지 흐름을 챙기고, 질문카드 · 미니게임이 있어 대화가 끊기지 않아요.'],
        ['q' => '내 연락처가 아무에게나 가진 않나요?', 'a' => '와인파티는 서로 선택한 분께만, 1:1은 서로 매칭됐거나 내가 선택한 분께만 연락처가 전해져요. 그 외에는 어디에도 공개되지 않아요.'],
        ['q' => '술을 못 마셔도 괜찮나요?', 'a' => '물론이에요. 술은 필수가 아니고, 와인 대신 음료도 준비돼 있어요.'],
        ['q' => '상대가 어떤 분인지 믿을 수 있나요?', 'a' => '미혼 · 안정적인 직업을 가진 분만 참여할 수 있어요. 입장할 때 신분증을, 남성분은 재직 서류까지 확인해요.'],
        ['q' => '앱 설치나 가입이 번거롭진 않나요?', 'a' => '앱 설치 없이 현장 QR 하나로 시작해요. 1분이면 끝나요.'],
    ];

    $crew = [
        ['title' => '현장을 직접 진행해요',   'body' => '참가자를 한 분씩 맞이하고, 대화가 잘 이어지도록 진행자가 처음부터 끝까지 챙겨요.'],
        ['title' => '서비스도 직접 만들어요', 'body' => '로테이션 · 매칭 · 게임까지 휴대폰 서비스를 운영진이 직접 개발해요. 불편한 점은 바로 고쳐요.'],
        ['title' => '매너는 끝까지 지켜요',   'body' => '진행을 방해하거나 매너를 지키지 않으면 퇴장 조치돼요. 모두가 편한 자리를 만들어요.'],
        ['title' => '개인정보는 꼭 지켜요',  'body' => '투표 결과와 연락처는 매칭 결과 외에는 어디에도 공개하지 않고, 마감 후 데이터는 안전하게 폐기해요.'],
    ];

    $faqs = [
        ['q' => '혼자 가도 괜찮을까요?',                'a' => '대부분 혼자 오세요! 진행자가 처음부터 끝까지 안내해서 어색할 틈이 없어요.'],
        ['q' => '앱을 따로 설치해야 하나요?',           'a' => '아니요. 현장에서 QR코드를 카메라로 찍으면 휴대폰 인터넷 화면에서 바로 시작돼요.'],
        ['q' => '무엇을 챙겨 가야 하나요?',             'a' => '신분증과 충전된 휴대폰을 꼭 챙겨 주세요. 남성분은 사원증 · 명함 등 재직 확인 서류도 필요해요.'],
        ['q' => '1:1 로테이션과 와인파티는 뭐가 달라요?', 'a' => '1:1은 테이블마다 한 쌍씩 앉아 여러 이성과 차례로 1:1 대화를 나눠요(한 분 약 10~15분). 와인파티는 와인 · 핑거푸드와 함께 3:3 · 4:4 테이블에서 단체로 어울리며 테이블을 옮기고, 2차 자유 대화도 있어요.'],
        ['q' => '오늘 온 모든 분과 대화하나요?',       'a' => '로테이션 횟수와 대화 시간은 그날 참여 인원에 따라 조정돼요. 그래서 인원에 따라 모든 분과 대화하지 못할 수도 있어요.'],
        ['q' => '매칭 결과는 언제 알 수 있나요?',        'a' => '1:1은 행사가 끝나고 퇴실 후 10분 안에, 와인파티는 다음 날 오전 9시 이후에 휴대폰으로 확인해요.'],
        ['q' => '내가 고른 사실을 상대가 알게 되나요?',   'a' => '와인파티는 서로 선택했을 때만 매칭으로 알려 드리고, 한쪽 선택은 공개되지 않아요(받은 표 수만 알려 드려요). 1:1은 내가 선택한 상대에게 매칭이 안 돼도 내 연락처가 공개될 수 있으니 신중하게 골라 주세요.'],
        ['q' => '매칭 선택과 애프터 선택은 뭐가 달라요?', 'a' => '1:1 소개팅에서 매칭 선택은 마음에 든 분 최대 3명(종료 전까지 수정 가능), 애프터 선택은 끝나고 커피 · 식사를 함께할 딱 1명(확정하면 수정 불가)이에요.'],
        ['q' => '라인업은 어떻게 정해지나요?',           'a' => '신청한 분들의 나이 · 직업 · 키를 미리 보여 드려요. 이름과 연락처는 공개하지 않아요. 성비에 맞춰 순차적으로 확정되고, 당일 노쇼 등으로 1~2명 차이가 날 수 있어요.'],
        ['q' => '사람이 적게 모이면 어떻게 되나요?',      'a' => '행사는 최소 4:4(남 4명 · 여 4명) 이상으로 진행돼요. 최소 인원이 모이지 않으면 행사가 취소되고 참가비는 100% 환불돼요.'],
        ['q' => '친구랑 같이 가도 되나요?',               'a' => '함께 오시는 건 환영이에요. 다만 로테이션 특성상 서로 다른 테이블로 배정될 수 있어요.'],
        ['q' => '늦거나 못 가게 되면 어떻게 하나요?',     'a' => '시작 시간 10분 이상 지각하면 입장이 제한될 수 있고, 원활한 진행을 위해 중간 퇴장은 어려워요. 늦거나 못 오시게 되면 꼭 미리 연락 주세요.'],
        ['q' => '주차가 되나요?',                         'a' => '전용 주차 공간은 없어요. 선릉역 근처라 대중교통 이용을 부탁드려요. 정확한 장소와 시간은 참가자 채팅방 공지 또는 문자로 안내드려요.'],
    ];

    $heroPhotos = array_values(array_merge(array_slice($images['solo'], 0, 3), array_slice($images['wine'], 0, 2), array_slice($images['solo'], 3)));
    $nextTwo    = array_slice($schedules, 0, 2);
    // 일정 달력: 이번 달 · 다음 달 2개. 날짜별 일정은 $schedules(예정 일정) 만 쓴다.
    $byDate = [];
    foreach ($schedules as $sc) { $byDate[$sc['date']][] = $sc; }
    // 이미 진행해 종료된 날: 달력 날짜에 "종료"만 표시 (이동 · 카드 없음)
    $endedDates = [];
    foreach ($ended as $en) { $endedDates[$en['date']][] = $en; }
    $calMonths = [];
    foreach ([0, 1] as $add) {
        $first = now()->startOfMonth()->addMonthsNoOverflow($add);
        $cells = array_fill(0, $first->dayOfWeek, null); // 앞쪽 빈칸 (일요일 시작)
        for ($d = 1; $d <= $first->daysInMonth; $d++) {
            $day     = $first->copy()->day($d);
            $cells[] = ['d' => $d, 'date' => $day->format('Y-m-d'), 'past' => $day->lt(now()->startOfDay()), 'today' => $day->isToday(), 'dow' => $day->dayOfWeek];
        }
        while (count($cells) % 7) { $cells[] = null; }
        $calMonths[] = ['label' => $first->format('Y년 n월'), 'cells' => $cells];
    }
    $LINEUP_FOLD = 6; // 일정 카드 안 라인업: 성별당 이만큼 먼저 보이고 나머지는 [모두 보기]

    $jsonLd = [
        ['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => '로테이블', 'alternateName' => ['Rotable', '로테이블 오프라인'], 'url' => url('/'), 'logo' => asset('images/logo.png'), 'sameAs' => ['https://online.rotable.kr']],
        ['@context' => 'https://schema.org', '@type' => 'Service', 'name' => '로테이블 로테이션 소개팅 · 와인파티', 'serviceType' => ['로테이션 소개팅', '1:1 소개팅', '와인파티', '소개팅 파티'], 'areaServed' => '서울 강남구 선릉역', 'provider' => ['@type' => 'Organization', 'name' => '로테이블']],
        ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $faqs)],
    ];
@endphp
<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>
    <title>로테이블 · 선릉 로테이션 소개팅 &amp; 와인파티 | 일정 · 라인업</title>
    <meta name="description" content="한자리에서 여러 분과 차례로 대화하는 로테이션 소개팅. 선릉역 근처 1:1 로테이션 소개팅 · 와인파티의 일정과 라인업, 사용법을 확인하세요.">
    <link rel="canonical" href="{{ route('public.offline') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="로테이블 · 선릉 로테이션 소개팅 & 와인파티">
    <meta property="og:description" content="1:1 로테이션 소개팅 · 와인파티 일정과 라인업을 한눈에. 100% 비밀 투표, 서로 선택하면 매칭 성사!">
    <meta property="og:image" content="{{ asset('images/rotable_main_banner.png') }}">
    <meta name="theme-color" content="#ffffff">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css">
    <link rel="preload" href="/fonts/lilita-one-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css">
    <script type="application/ld+json">{!! str_replace('<', '\u003c', json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) !!}</script>

    <style>
        /* 로고 폰트: 참가자 화면 헤더(app.blade.php)와 같은 Lilita One 자체 호스팅 */
        @font-face{ font-family:'Lilita One'; font-style:normal; font-weight:400; font-display:swap; src:url('/fonts/lilita-one-latin.woff2') format('woff2'); unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD; }
        /* 색 · 간격은 online.rotable.kr 랜딩(globals.css)과 같은 값 */
        :root{
            --b50:#fff0f6; --b100:#ffe0ee; --b200:#ffc2dc; --b300:#ff93c0; --b400:#ff5fa3; --b500:#ff2d8a; --b600:#e0147a; --b700:#b30f66; --coral:#ff5a6e;
            --z900:#18181b; --z700:#3f3f46; --z600:#52525b; --z500:#71717a; --z100:#f4f4f5; --z50:#fafafa;
            --male:#0369a1; --male-bg:#f0f9ff; --male-line:#bae6fd; --female:#be123c; --female-bg:#fff1f2; --female-line:#fecdd3;
            --hh:72px;
        }
        @media (min-width: 768px){ :root{ --hh:88px; } }  /* online PublicHeader 의 --public-header-row-h (4.5rem / 768px↑ 5.5rem) */
        *{ box-sizing:border-box; }
        html{ scroll-behavior:smooth; -webkit-text-size-adjust:100%; }
        .hero .wrap > *, .grid2 > *, .grid4 > *, .games > *, .faq-wrap > *, .ev-top > *{ min-width:0; }
        body{ margin:0; background:#fff; color:var(--z900); font-family:'Pretendard Variable',Pretendard,'Apple SD Gothic Neo',sans-serif; line-height:1.6; word-break:keep-all; overflow-x:clip; overflow-wrap:break-word; }
        html{ overflow-x:clip; }
        img{ max-width:100%; display:block; }
        a{ color:inherit; text-decoration:none; }
        .wrap{ width:100%; max-width:1152px; margin:0 auto; padding:0 16px; }
        @media (min-width: 640px){ .wrap{ padding:0 32px; } }
        section{ border-top:1px solid var(--b100); scroll-margin-top:calc(var(--hh) + 52px); }
        .sec{ padding-top:44px; padding-bottom:44px; }
        @media (min-width: 640px){ .sec{ padding-top:52px; padding-bottom:52px; } }
        .soft{ background:radial-gradient(48rem 22rem at 100% 0%, var(--b100), transparent 65%), radial-gradient(40rem 20rem at 0% 100%, #ffe8e0, transparent 65%), #fffafb; }
        .kicker{ font-size:.88rem; font-weight:800; color:var(--b700); }
        h2{ margin:8px 0 0; font-size:clamp(1.85rem, 4vw, 2.25rem); font-weight:800; letter-spacing:-.02em; line-height:1.25; }
        .lead{ margin:12px 0 0; max-width:42rem; color:var(--z600); font-size:1rem; line-height:1.7; }
        .gap{ margin-top:24px; }
        .card{ border-radius:24px; border:1px solid var(--b100); background:#fff; padding:20px; }
        @media (min-width: 640px){ .card{ padding:24px; } }
        .grid2{ display:grid; gap:16px; } @media (min-width: 768px){ .grid2{ grid-template-columns:repeat(2, minmax(0, 1fr)); } }
        .grid4{ display:grid; gap:16px; } @media (min-width: 640px){ .grid4{ grid-template-columns:repeat(2, minmax(0, 1fr)); } } @media (min-width: 1024px){ .grid4{ grid-template-columns:repeat(4, minmax(0, 1fr)); } }
        .btn{ display:inline-flex; align-items:center; justify-content:center; gap:6px; min-height:48px; padding:0 22px; border-radius:16px; font-weight:800; font-size:1rem; border:0; cursor:pointer; font-family:inherit; white-space:nowrap; transition:transform .12s; }
        .btn:active{ transform:scale(.97); }
        .btn-jelly{ background:linear-gradient(135deg, var(--b500), var(--coral)); color:#fff; box-shadow:0 12px 24px -12px rgba(255,45,138,.7); }
        .btn-line{ background:#fff; color:var(--b700); border:1px solid var(--b200); }
        .num{ font-size:.88rem; font-weight:800; color:var(--b500); }

        /* ── 헤더 + 구역 바로가기 (online PublicHeader 와 같은 모양) ── */
        header.top{ position:sticky; top:0; z-index:40; background:rgba(255,255,255,.95); backdrop-filter:blur(8px); -webkit-backdrop-filter:blur(8px); border-bottom:1px solid var(--b100); padding-top:env(safe-area-inset-top); }
        header.top .row1{ display:flex; align-items:center; gap:8px; min-height:var(--hh); }
        @media (min-width: 640px){ header.top .row1{ gap:12px; } }
        .brand{ display:flex; align-items:center; gap:8px; font-family:'Lilita One',system-ui,sans-serif; font-weight:400; font-size:1.25rem; line-height:1; letter-spacing:.025em; color:var(--z900); }
        .brand span{ transform:translateY(1px); }
        .brand img{ height:40px; width:40px; object-fit:contain; }
        .hlink{ display:inline-flex; align-items:center; min-height:44px; padding:0 10px; border-radius:16px; border:1px solid var(--b200); background:#fff; font-size:.9rem; font-weight:800; color:var(--b700); white-space:nowrap; }
        .hlinks{ margin-left:auto; display:flex; gap:6px; }
        @media (min-width: 640px){ .hlink{ padding:0 16px; font-size:.9rem; } .hlinks{ gap:8px; } }
        .secnav{ display:flex; gap:6px; overflow-x:auto; padding:0 0 10px; scrollbar-width:none; -webkit-overflow-scrolling:touch; }
        .secnav::-webkit-scrollbar{ display:none; }
        .secnav a{ flex:0 0 auto; padding:7px 13px; border-radius:999px; font-size:.86rem; font-weight:700; color:var(--z600); background:var(--z50); border:1px solid var(--z100); }
        .secnav a.is-on{ background:var(--b500); border-color:var(--b500); color:#fff; }

        @media (max-width: 420px){
            .hlink{ font-size:.85rem; }
            .stat span{ font-size:.8rem; }
        }
        .brand{ white-space:nowrap; flex:0 0 auto; }

        /* ── 히어로 ── */
        .hero{ border-top:0; background:radial-gradient(60rem 30rem at 100% -10%, var(--b100), transparent 60%), radial-gradient(40rem 24rem at -10% 110%, #ffe8e0, transparent 60%), #fff; }
        .hero .wrap{ display:grid; gap:32px; align-items:center; padding-top:36px; padding-bottom:44px; }
        @media (min-width: 1024px){ .hero .wrap{ grid-template-columns:minmax(0,1fr) minmax(0,1.02fr); gap:48px; padding-top:52px; padding-bottom:52px; } }
        .hero h1{ margin:0; }
        .hero h1 .eyebrow{ display:block; font-size:.95rem; font-weight:800; color:var(--b700); }
        .hero h1 .big{ display:block; margin-top:12px; font-size:clamp(2.1rem, 5.2vw, 3.6rem); font-weight:800; line-height:1.17; letter-spacing:-.03em; }
        .hero h1 .big em{ font-style:normal; color:var(--b700); }
        .pill-dark{ margin-top:20px; display:flex; flex-wrap:wrap; gap:4px 8px; padding:12px 16px; border-radius:16px; background:var(--z900); color:#fff; font-size:.9rem; font-weight:800; }
        .pill-dark span:last-child{ color:var(--b200); }
        .next{ margin-top:22px; padding:16px; border-radius:24px; border:2px solid var(--b300); background:var(--b50); }
        .next-head{ display:flex; flex-wrap:wrap; align-items:center; gap:8px; }
        .tag{ display:inline-flex; align-items:center; gap:4px; padding:4px 12px; border-radius:999px; background:var(--b500); color:#fff; font-size:.85rem; font-weight:800; }
        .next-list{ display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:8px; margin-top:12px; }
        .next-item{ display:flex; flex-direction:column; gap:4px; padding:12px; border-radius:16px; background:#fff; box-shadow:inset 0 0 0 1px var(--b200); }
        .next-item b{ font-size:1.05rem; font-weight:800; }
        .next-item small{ color:var(--z500); font-weight:700; font-size:.8rem; }
        .next-item .g{ display:flex; gap:6px; flex-wrap:wrap; font-size:.82rem; font-weight:800; }
        .hero-btns{ display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:14px; }
        @media (min-width: 640px){ .hero-btns{ display:flex; } }
        /* 사진 스와이프: online.rotable.kr 의 PhotoSwiper 와 같은 구조 · 점 모양
           - 그리드 · 플렉스 안에서 Swiper 가 슬라이드 전체 폭만큼 부모를 늘리지 않게 min-width:0 상자(.sw-box)로 감싼다 (모바일에서 화면이 옆으로 넓어지던 원인)
           - 점은 사진 아래(static), 분홍 점 + 지금 사진은 길쭉한 진분홍 알약 */
        .sw-box{ width:100%; min-width:0; }
        .photo-swiper{ overflow:hidden; border-radius:24px; }
        .photo-swiper .ph{ position:relative; aspect-ratio:4/3; overflow:hidden; border-radius:24px; background:var(--b100); }
        .photo-swiper .ph img{ position:absolute; inset:0; width:100%; height:100%; object-fit:cover; }
        .photo-swiper .ph.is-contain{ aspect-ratio:16/9; border:1px solid var(--b100); background:#fff; }
        .photo-swiper .ph.is-contain img{ object-fit:contain; }
        .photo-swiper .swiper-pagination{ position:static; margin-top:.75rem; line-height:1; }
        .photo-swiper .swiper-pagination-bullet{ background:var(--b300); opacity:1; transition:width .2s; }
        .photo-swiper .swiper-pagination-bullet-active{ background:var(--b500); width:1.25rem; border-radius:9999px; }
        .caption{ margin-top:8px; text-align:center; font-size:.82rem; color:var(--z500); }

        /* ── 숫자 ── */
        .stats{ display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:10px; }
        @media (min-width: 768px){ .stats{ grid-template-columns:repeat(4, minmax(0,1fr)); } }
        .stat{ text-align:center; padding:18px 8px; }
        .stat .e{ font-size:1.6rem; }
        .stat b{ display:block; margin-top:2px; font-size:clamp(1.8rem, 6vw, 2.6rem); font-weight:900; color:var(--b500); letter-spacing:-.03em; line-height:1.1; }
        .stat b small{ font-size:.5em; color:var(--b700); margin-left:2px; }
        .stat span{ color:var(--z600); font-weight:700; font-size:.88rem; }

        /* ── 일정 달력 (이번 달 · 다음 달) ── */
        .cal-wrap{ display:grid; gap:16px; margin-top:20px; }
        @media (min-width: 768px){ .cal-wrap{ grid-template-columns:repeat(2, minmax(0, 1fr)); } }
        .cal{ border-radius:24px; border:1px solid var(--b100); background:#fff; padding:16px 12px 14px; box-shadow:0 18px 40px -32px rgba(179,15,102,.45); }
        @media (min-width: 640px){ .cal{ padding:20px 18px 18px; } }
        .cal-head{ display:flex; align-items:center; justify-content:space-between; padding:0 4px 10px; }
        .cal-head b{ font-size:1.15rem; font-weight:900; }
        .cal-head small{ font-size:.8rem; font-weight:700; color:var(--z500); }
        .cal-grid{ display:grid; grid-template-columns:repeat(7, minmax(0, 1fr)); gap:4px; }
        .cal-dow{ text-align:center; font-size:.75rem; font-weight:800; color:var(--z500); padding:2px 0 6px; }
        .cal-dow.sun{ color:#e11d48; } .cal-dow.sat{ color:#2563eb; }
        .cal-day{ position:relative; display:flex; flex-direction:column; align-items:center; justify-content:flex-start; gap:3px; min-height:58px; padding:6px 2px; border-radius:12px; border:0; background:transparent; font-family:inherit; color:var(--z700); font-size:.9rem; font-weight:700; }
        @media (min-width: 640px){ .cal-day{ min-height:66px; } }
        .cal-day.sun{ color:#e11d48; } .cal-day.sat{ color:#2563eb; }
        .cal-day.past{ color:#d4d4d8; }
        .cal-day.today .n{ display:inline-flex; align-items:center; justify-content:center; width:24px; height:24px; border-radius:50%; box-shadow:inset 0 0 0 1.5px var(--b300); }
        .cal-day.has{ cursor:pointer; background:var(--b50); box-shadow:inset 0 0 0 1px var(--b200); color:var(--z900); font-weight:900; }
        .cal-day.has:active{ transform:scale(.96); }
        @media (hover: hover){ .cal-day.has:hover{ background:var(--b100); } }
        .cal-day .evs{ display:flex; flex-direction:column; gap:2px; width:100%; }
        .cal-day .ev-chip{ display:block; width:100%; border:0; cursor:pointer; font-family:inherit; padding:3px 2px; border-radius:6px; font-size:.66rem; font-weight:800; line-height:1.35; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; background:linear-gradient(135deg, var(--b500), var(--coral)); }
        .cal-day .ev-chip.wine{ background:linear-gradient(135deg, #7a1f3d, #c2255c); }
        .cal-day .ev-chip.ended{ cursor:default; text-align:center; background:var(--z100); color:var(--z500); }
        .cal-day .ev-stat{ display:block; text-align:center; font-size:.62rem; font-weight:800; line-height:1.25; color:var(--b700); white-space:nowrap; }
        .cal-legend{ display:flex; flex-wrap:wrap; gap:6px 14px; margin-top:12px; font-size:.8rem; font-weight:700; color:var(--z600); }
        .cal-legend i{ display:inline-block; width:10px; height:10px; border-radius:3px; margin-right:5px; vertical-align:-1px; background:linear-gradient(135deg, var(--b500), var(--coral)); }
        .cal-legend i.wine{ background:linear-gradient(135deg, #7a1f3d, #c2255c); }
        .ev{ scroll-margin-top:calc(var(--hh) + 60px); }
        .ev.is-flash{ animation:evFlash 1.4s ease; }
        @keyframes evFlash{ 0%,100%{ box-shadow:0 18px 40px -30px rgba(179,15,102,.45); } 30%{ box-shadow:0 0 0 4px var(--b300); } }

        /* ── 일정 + 라인업 (일정 카드마다 라인업을 바로 보여준다) ── */
        .filter{ display:flex; gap:8px; flex-wrap:wrap; }
        .filter button{ min-height:44px; padding:0 16px; border-radius:999px; border:1px solid var(--b200); background:#fff; font-weight:800; color:var(--b700); cursor:pointer; font-family:inherit; font-size:.92rem; }
        .filter button.is-on{ background:var(--b500); border-color:var(--b500); color:#fff; }
        .events{ display:grid; gap:16px; }
        .ev{ border-radius:28px; border:1px solid var(--b100); background:#fff; overflow:hidden; box-shadow:0 18px 40px -30px rgba(179,15,102,.45); }
        .ev-top{ display:grid; grid-template-columns:92px minmax(0,1fr); gap:16px; padding:18px; }
        @media (min-width: 768px){ .ev-top{ grid-template-columns:110px minmax(0,1fr) auto; align-items:center; padding:22px 24px; } }
        .ev-date{ display:flex; flex-direction:column; align-items:center; justify-content:center; border-radius:20px; padding:12px 6px; color:#fff; background:linear-gradient(160deg, var(--b500), var(--coral)); }
        .ev.is-wine .ev-date{ background:linear-gradient(160deg, #7a1f3d, #c2255c); }
        .ev-date b{ font-size:1.9rem; font-weight:900; line-height:1; letter-spacing:-.02em; }
        .ev-date span{ margin-top:6px; font-weight:800; font-size:.9rem; }
        .ev-date small{ font-weight:700; font-size:.8rem; opacity:.9; }
        .ev-type{ display:inline-block; padding:3px 10px; border-radius:999px; font-size:.78rem; font-weight:800; background:var(--b50); color:var(--b700); border:1px solid var(--b200); }
        .ev.is-wine .ev-type{ background:#f9eef2; color:#7a1f3d; border-color:#ecc9d6; }
        .ev h3{ margin:6px 0 0; font-size:1.15rem; font-weight:800; line-height:1.4; }
        .ev-meta{ margin-top:4px; font-size:.86rem; color:var(--z500); font-weight:700; }
        .gp{ display:inline-flex; align-items:center; gap:4px; padding:5px 11px; border-radius:999px; font-weight:800; font-size:.86rem; }
        .gp.m{ background:var(--male-bg); color:var(--male); box-shadow:inset 0 0 0 1px var(--male-line); }
        .gp.f{ background:var(--female-bg); color:var(--female); box-shadow:inset 0 0 0 1px var(--female-line); }
        .ev-gp{ display:flex; gap:6px; flex-wrap:wrap; margin-top:10px; }
        .ev-apply{ grid-column:1 / -1; display:flex; flex-wrap:wrap; gap:8px; }
        @media (min-width: 768px){ .ev-apply{ grid-column:auto; flex-direction:column; } }
        .ev-apply a, .ev-apply span{ display:inline-flex; align-items:center; justify-content:center; flex:1 1 0; min-height:46px; padding:0 18px; border-radius:14px; font-weight:800; font-size:.95rem; white-space:nowrap; }
        .ev-apply .off{ background:var(--z100); color:#a1a1aa; }
        .lineup{ border-top:1px dashed var(--b200); background:linear-gradient(180deg, #fffafc, #fff); padding:16px 18px 18px; }
        @media (min-width: 768px){ .lineup{ padding:18px 24px 22px; } }
        .lineup-title{ display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:2px 8px; font-weight:900; font-size:1rem; }
        .lineup-title small{ font-weight:700; color:var(--z500); font-size:.8rem; }
        .lu-cols{ display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:10px; margin-top:10px; }
        .lu-col{ min-width:0; border-radius:18px; padding:10px; }
        .lu-col.m{ background:var(--male-bg); box-shadow:inset 0 0 0 1px var(--male-line); }
        .lu-col.f{ background:var(--female-bg); box-shadow:inset 0 0 0 1px var(--female-line); }
        .lu-col h4{ margin:0 0 6px; display:flex; flex-wrap:wrap; justify-content:space-between; gap:0 4px; font-size:.92rem; font-weight:900; padding:2px 4px; }
        .lu-col.m h4{ color:var(--male); } .lu-col.f h4{ color:var(--female); }
        .lu-p{ display:flex; gap:8px; align-items:center; height:86px; padding:0 8px; border-radius:12px; background:#fff; margin-top:6px; overflow:hidden; }
        .lu-p .no{ flex:0 0 auto; width:24px; height:24px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:.72rem; font-weight:900; color:#fff; }
        .lu-col.m .no{ background:#38bdf8; } .lu-col.f .no{ background:#fb7185; }
        .lu-p .t{ flex:1; min-width:0; }
        .lu-p .t b{ display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-size:.9rem; font-weight:800; line-height:1.3; }
        .lu-p .t span{ display:block; font-size:.78rem; color:var(--z500); font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .lu-p .t .mr{ display:-webkit-box; -webkit-box-orient:vertical; -webkit-line-clamp:2; overflow:hidden; white-space:normal; margin-top:2px; font-size:.76rem; font-weight:700; line-height:1.35; color:var(--z700); }
        .lu-p .t .mr::before{ content:'✨ '; }
        .lu-p.wait .t b{ color:#c4b5bd; }
        .lu-avg{ display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:4px; margin:0 0 4px; }
        .lu-avg div{ display:flex; flex-direction:column; align-items:center; padding:6px 2px; border-radius:10px; background:#fff; }
        .lu-avg small{ font-size:.7rem; font-weight:700; color:var(--z500); line-height:1.2; white-space:nowrap; }
        .lu-avg b{ font-size:1rem; font-weight:900; line-height:1.3; white-space:nowrap; }
        .lu-col.m .lu-avg b{ color:var(--male); } .lu-col.f .lu-avg b{ color:var(--female); }
        .lu-avg b em{ font-style:normal; font-size:.72rem; margin-left:1px; }
        .lu-p.is-fold{ display:none; }
        .lineup.is-open .lu-p.is-fold{ display:flex; }
        .lu-more{ margin-top:10px; width:100%; min-height:42px; border-radius:12px; border:1px dashed var(--b300); background:#fff; color:var(--b700); font-weight:800; font-family:inherit; cursor:pointer; }
        /* PC: 칸이 넓어 카드 글자가 왼쪽에 몰려 보이므로, 성별 칸 안에서 카드를 2열로 놓는다 */
        .lu-list{ display:block; }
        @media (min-width: 900px){
            .lu-list{ display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:6px; margin-top:6px; }
            .lu-list .lu-p{ margin-top:0; }
            .lu-avg{ max-width:320px; margin:0 auto 4px; }
        }
        @media (max-width: 380px){ .lu-cols{ gap:6px; } .lu-col{ padding:6px; } .lu-p{ gap:6px; padding:0 6px; } .lu-p .t b{ font-size:.85rem; } .lu-p .t span{ font-size:.74rem; } }

        /* ── 프로그램 ── */
        .prog h3{ margin:0; font-size:1.35rem; font-weight:800; }
        .prog p.body{ margin:8px 0 0; color:var(--z600); }
        .prog .sw-box{ margin-top:16px; }
        .flow{ list-style:none; margin:16px 0 0; padding:0; display:flex; flex-direction:column; gap:10px; }
        .flow li{ display:flex; gap:12px; }
        .flow .n{ flex:0 0 auto; width:30px; height:30px; border-radius:50%; background:var(--b100); color:var(--b700); display:flex; align-items:center; justify-content:center; font-weight:900; font-size:.85rem; }
        .flow b{ display:block; font-weight:800; }
        .flow span{ display:block; font-size:.9rem; color:var(--z600); }

        /* ── 서비스 화면 ── */
        .tabs{ display:inline-grid; grid-template-columns:1fr 1fr; gap:4px; padding:4px; border-radius:16px; background:var(--b50); border:1px solid var(--b100); }
        .tabs button{ min-height:44px; padding:0 18px; border-radius:12px; border:0; background:transparent; font-weight:800; color:var(--b700); cursor:pointer; font-family:inherit; font-size:.95rem; }
        .tabs button.is-on{ background:#fff; box-shadow:0 4px 12px -6px rgba(179,15,102,.4); }
        /* 서비스 화면: 실제 앱 화면을 HTML 로 그린 목업 (스크린샷 대신 — 어떤 폭에서도 선명하고 가짜 값만 쓴다)
           모바일은 가로 스크롤(스냅), 넓은 화면은 한 줄 그리드 */
        .mock-row{ display:grid; grid-auto-flow:column; grid-auto-columns:minmax(232px, 72vw); gap:16px; overflow-x:auto; scroll-snap-type:x mandatory; padding:8px 16px 18px; scrollbar-width:none; -webkit-overflow-scrolling:touch; }
        .mock-row::-webkit-scrollbar{ display:none; }
        .mock-row > *{ scroll-snap-align:center; }
        @media (min-width: 640px){ .mock-row{ grid-auto-columns:240px; padding-left:32px; padding-right:32px; } }
        @media (min-width: 1152px){ .mock-row{ grid-auto-flow:row; grid-template-columns:repeat(5, minmax(0, 1fr)); overflow:visible; max-width:1152px; margin:0 auto; } }
        .mock-hint{ text-align:center; font-size:.8rem; color:var(--z500); margin-top:-6px; }
        @media (min-width: 1152px){ .mock-hint{ display:none; } }
        .screen-panel{ display:none; } .screen-panel.is-on{ display:block; }
        .phone{ border-radius:32px; padding:8px; background:var(--z900); box-shadow:0 22px 44px -26px rgba(0,0,0,.6); }
        .scr{ position:relative; height:440px; border-radius:25px; overflow:hidden; background:#f7f7f9; display:flex; flex-direction:column; font-size:11px; line-height:1.45; }
        .scr-head{ display:flex; align-items:center; justify-content:space-between; gap:6px; padding:12px 12px 10px; background:#fff; border-radius:0 0 16px 16px; box-shadow:0 4px 10px -8px rgba(207,47,76,.5); }
        .scr-head b{ font-size:13px; font-weight:900; color:#b30f66; }
        .scr-head small{ display:block; font-size:9px; color:var(--z500); font-weight:700; }
        .scr-head .me{ padding:3px 8px; border-radius:999px; background:#e0f2fe; color:#0369a1; font-weight:800; font-size:10px; }
        .scr-body{ flex:1; overflow:hidden; padding:10px; display:flex; flex-direction:column; gap:7px; }
        .scr-nav{ display:flex; background:#fff; border-top:1.5px solid #fbcfe8; border-radius:16px 16px 0 0; }
        .scr-nav span{ flex:1; text-align:center; padding:6px 0 7px; font-size:9px; font-weight:700; color:#a1a1aa; }
        .scr-nav span i{ display:block; font-style:normal; font-size:14px; line-height:1.2; }
        .scr-nav span.on{ color:#cf2f4c; font-weight:900; }
        .s-h1{ font-size:13px; font-weight:900; }
        .s-p{ color:var(--z500); font-size:10px; }
        .s-turn{ display:inline-block; align-self:flex-start; padding:3px 8px; border-radius:7px; background:#b02a4a; color:#fff; font-weight:800; font-size:10px; }
        .s-card{ border-radius:11px; padding:8px 9px; background:#fff1f2; border:1px solid #fecdd3; }
        .s-card.sel{ box-shadow:0 0 0 2px #b02a4a; }
        .s-card.dim{ opacity:.45; }
        .s-top{ display:flex; align-items:center; gap:4px; font-weight:800; font-size:12px; }
        .s-chip{ padding:1px 6px; border-radius:999px; font-size:9px; font-weight:800; background:#e4e4e7; color:#52525b; }
        .s-chip.mbti{ background:#fce7f3; color:#be185d; }
        .s-chip.send{ background:#b02a4a; color:#fff; }
        .s-chip.ok{ background:#fb7185; color:#fff; }
        .s-check{ margin-left:auto; width:18px; height:18px; border-radius:50%; border:1.5px solid #d4d4d8; display:flex; align-items:center; justify-content:center; font-size:10px; color:transparent; background:#fff; font-weight:900; }
        .s-check.on{ background:#b02a4a; border-color:#b02a4a; color:#fff; }
        .s-tags{ display:flex; flex-wrap:wrap; gap:3px; margin-top:5px; }
        .s-tags span{ padding:1px 5px; border-radius:999px; border:1px solid #d4d4d8; background:#fff; font-size:9px; font-weight:700; color:#3f3f46; }
        .s-save{ margin-top:auto; text-align:center; padding:9px 0; border-radius:12px; background:#b02a4a; color:#fff; font-weight:800; font-size:11px; }
        .s-hero{ border-radius:16px; padding:14px 10px; text-align:center; color:#fff; background:linear-gradient(135deg,#ff6b9a,#ff5a6e); }
        .s-hero b{ display:block; font-size:13px; font-weight:900; }
        .s-hero span{ display:inline-block; margin-top:6px; padding:4px 10px; border-radius:999px; background:rgba(255,255,255,.22); font-weight:800; font-size:10px; }
        .s-ok{ border-radius:12px; padding:10px; text-align:center; background:#fff1f2; border:1px solid #fecdd3; color:#e11d48; font-weight:800; }
        .s-phone{ margin-top:6px; display:flex; align-items:center; gap:6px; padding:7px 8px; border-radius:9px; background:#fff; color:#e11d48; font-weight:900; font-size:12px; box-shadow:0 2px 8px -4px rgba(0,0,0,.2); }
        .s-phone small{ display:block; font-size:8px; color:#fb7185; font-weight:700; }
        .s-score{ border-radius:14px; padding:12px; text-align:center; background:#fff5f6; border:1px solid #fecdd3; }
        .s-score b{ font-size:26px; font-weight:900; color:#b02a4a; }
        .s-score b small{ font-size:12px; color:var(--z500); }
        .s-box{ border-radius:11px; padding:8px 9px; background:#fff; border:1px solid #e4e4e7; }
        .s-box b{ display:block; font-weight:800; font-size:10.5px; }
        .s-tabs{ display:flex; padding:3px; border-radius:10px; background:#e4e4e7; }
        .s-tabs span{ flex:1; text-align:center; padding:5px 0; border-radius:8px; font-weight:800; font-size:10px; color:#71717a; }
        .s-tabs span.on{ background:#fff; color:#b30f66; }
        .s-msg{ border-radius:11px; padding:8px 9px; background:#f4f4f5; border:1px solid #e4e4e7; }
        .s-msg b{ display:flex; justify-content:space-between; font-size:10.5px; }
        .s-msg b small{ color:#a1a1aa; font-weight:600; font-size:8.5px; }
        .s-tip{ border-radius:11px; padding:8px 9px; background:#fffbeb; border:1px solid #fde68a; color:#92400e; font-size:9.5px; }
        .s-after{ border-radius:14px; padding:14px 10px; text-align:center; background:linear-gradient(135deg,#fff1f2,#fdf2f8); border:1px solid #fecdd3; }
        .s-after b{ display:block; color:#e11d48; font-weight:900; font-size:12px; }
        .s-after .num{ display:inline-block; margin-top:8px; padding:6px 14px; border-radius:10px; background:#fff; color:#e11d48; font-weight:900; font-size:14px; box-shadow:0 2px 8px -4px rgba(0,0,0,.2); }
        .s-game{ display:flex; gap:8px; align-items:center; border-radius:13px; padding:9px; border:1.5px solid; }
        .s-game i{ font-style:normal; width:32px; height:32px; border-radius:9px; background:#fff; display:flex; align-items:center; justify-content:center; font-size:17px; flex:0 0 auto; }
        .s-game b{ display:block; font-size:11.5px; font-weight:900; }
        .s-game small{ display:block; font-size:9px; color:#52525b; }
        .s-q{ border-radius:16px; padding:16px 10px; text-align:center; background:#faf5ff; border:1.5px solid #e9d5ff; font-weight:900; font-size:12.5px; }
        .s-q small{ display:inline-block; margin-bottom:6px; padding:2px 8px; border-radius:999px; background:#fff; color:#9333ea; font-size:9px; }
        .s-bar{ display:flex; height:22px; border-radius:8px; overflow:hidden; border:1px solid #e4e4e7; font-size:9px; font-weight:900; }
        .s-bar span{ display:flex; align-items:center; padding:0 7px; }
        .s-yn{ display:grid; grid-template-columns:1fr 1fr; gap:7px; }
        .s-yn span{ border-radius:12px; padding:12px 0; text-align:center; font-weight:900; font-size:12px; background:#fff; }
        .s-yn span i{ display:block; font-style:normal; font-size:18px; }
        .screen-cap{ margin-top:12px; text-align:center; }
        .screen-cap b{ display:block; font-weight:800; }
        .screen-cap span{ display:block; margin-top:2px; font-size:.88rem; color:var(--z600); }

        /* ── 미니게임 ── */
        .games{ display:grid; gap:16px; align-items:center; }
        @media (min-width: 1024px){ .games{ grid-template-columns:1.2fr .8fr; gap:40px; } }
        .game{ display:flex; gap:14px; align-items:flex-start; }
        .game .ico{ flex:0 0 auto; width:56px; height:56px; border-radius:18px; background:var(--b50); display:flex; align-items:center; justify-content:center; font-size:1.8rem; }
        .game h3{ margin:0; font-size:1.08rem; font-weight:800; }
        .game p{ margin:4px 0 0; font-size:.92rem; color:var(--z600); }
        .spice{ margin-top:4px; font-size:.85rem; letter-spacing:2px; }
        .games .phone{ width:100%; max-width:270px; margin:0 auto; }

        /* ── 사용법 ── */
        .guide-card{ display:flex; flex-direction:column; gap:10px; }
        .guide-card .e{ font-size:2rem; }
        .guide-card h3{ margin:0; font-size:1.15rem; font-weight:800; }
        .guide-card p{ margin:0; color:var(--z600); font-size:.95rem; flex:1; }
        .guide-card .btn{ width:100%; }
        .guide-card.is-demo{ background:linear-gradient(135deg, var(--b500), var(--coral)); color:#fff; border-color:transparent; }
        .guide-card.is-demo p{ color:rgba(255,255,255,.92); }
        .guide-card.is-demo .btn{ background:#fff; color:var(--b700); }

        /* ── 걱정 · 운영진 · 안심 ── */
        .worry dt{ font-size:1.08rem; font-weight:800; }
        .worry dd{ margin:8px 0 0; color:var(--z600); }
        .crew-card .num{ display:block; }
        .crew-card h3{ margin:4px 0 0; font-size:1.1rem; font-weight:800; }
        .crew-card p{ margin:8px 0 0; color:var(--z600); }
        .join-card h3{ margin:0; font-size:1.4rem; font-weight:800; }
        .join-card ul{ list-style:none; margin:12px 0 0; padding:0; display:flex; flex-direction:column; gap:8px; }
        .join-card li{ display:flex; gap:8px; font-weight:700; }
        .join-card li::before{ content:'✓'; color:var(--b500); font-weight:900; }
        .join-card.m{ background:var(--male-bg); border-color:var(--male-line); } .join-card.m h3{ color:var(--male); }
        .join-card.f{ background:var(--female-bg); border-color:var(--female-line); } .join-card.f h3{ color:var(--female); }
        .rules{ background:var(--z900); border-color:var(--z900); color:#fff; }
        .rules h3{ margin:0; font-size:1.15rem; font-weight:800; }
        .rules ul{ list-style:none; margin:14px 0 0; padding:0; display:flex; flex-direction:column; gap:12px; }
        .rules li b{ display:block; color:var(--b200); font-weight:800; }
        .rules li span{ display:block; margin-top:2px; font-size:.9rem; color:#d4d4d8; }

        /* ── 후기 ── */

        /* ── 온라인 · FAQ · 마지막 ── */
        .promo{ display:flex; flex-direction:column; gap:16px; border-radius:24px; border:1px solid var(--b200); background:#fff; padding:24px; box-shadow:0 18px 40px -30px rgba(179,15,102,.45); }
        @media (min-width: 640px){ .promo{ flex-direction:row; align-items:center; padding:28px 32px; } }
        .promo .ico{ flex:0 0 auto; width:48px; height:48px; border-radius:50%; background:var(--b50); display:flex; align-items:center; justify-content:center; font-size:1.5rem; }
        .promo .txt{ flex:1; min-width:0; }
        .promo h3{ margin:2px 0 0; font-size:1.2rem; font-weight:800; }
        .promo p{ margin:4px 0 0; font-size:.92rem; color:var(--z600); }
        .faq-wrap{ display:grid; gap:24px; }
        @media (min-width: 1024px){ .faq-wrap{ grid-template-columns:.8fr 1.2fr; gap:48px; } }
        .faq{ border-top:1px solid var(--b100); }
        .faq details{ border-bottom:1px solid var(--b100); }
        .faq summary{ list-style:none; cursor:pointer; display:flex; align-items:center; justify-content:space-between; gap:12px; min-height:56px; padding:16px 0; font-weight:800; }
        .faq summary::-webkit-details-marker{ display:none; }
        .faq summary::after{ content:'＋'; flex:0 0 auto; color:var(--b700); font-size:1.15rem; transition:transform .2s; }
        .faq details[open] summary::after{ transform:rotate(45deg); }
        .faq p{ margin:0; padding:0 0 16px; color:var(--z600); }
        .final{ text-align:center; padding:36px 20px; border-radius:28px; border:1px solid var(--b100); background:#fff; box-shadow:0 24px 50px -36px rgba(179,15,102,.5); }
        .final h2{ margin:0; }
        .final .btns{ display:flex; flex-wrap:wrap; justify-content:center; gap:8px; margin-top:22px; }
        footer{ border-top:1px solid var(--b100); padding:24px 0 calc(96px + env(safe-area-inset-bottom)); }
        @media (min-width: 768px){ footer{ padding-bottom:24px; } }
        footer .wrap{ display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px 16px; font-size:.88rem; color:var(--z500); }
        footer a{ font-weight:700; color:var(--z700); }

        /* ── 모바일 하단 고정 (online 과 같은 위치) ── */
        .mo-bar{ position:fixed; inset:auto 0 0 0; z-index:30; border-top:1px solid var(--b100); background:rgba(255,255,255,.96); backdrop-filter:blur(8px); -webkit-backdrop-filter:blur(8px); padding:12px 16px calc(12px + env(safe-area-inset-bottom)); }
        .mo-bar .in{ max-width:28rem; margin:0 auto; display:grid; grid-template-columns:1fr 1fr; gap:8px; }
        @media (min-width: 768px){ .mo-bar{ display:none; } }
    </style>
</head>
<body>

<header class="top">
    <div class="wrap">
        <div class="row1">
            <a href="#top" class="brand"><img src="{{ asset('images/logo-sm.png') }}" alt="" width="40" height="40"><span>Rotable</span></a>
            <div class="hlinks">
                <a href="{{ route('public.usage', ['type' => 'solo']) }}" class="hlink">사용법</a>
                <a href="#schedule" class="hlink" style="background:var(--b500); color:#fff; border-color:var(--b500);">일정 · 신청</a>
            </div>
        </div>
        <nav class="secnav" aria-label="구역 바로가기">
            @foreach ($sections as $id => $label)
                <a href="#{{ $id }}">{{ $label }}</a>
            @endforeach
        </nav>
    </div>
</header>

<main>
    {{-- ① 히어로 --}}
    <section class="hero" id="top" aria-labelledby="hero-title">
        <div class="wrap">
            <div data-aos="fade-up">
                <h1 id="hero-title">
                    <span class="eyebrow">로테이블 · 선릉역 로테이션 소개팅 &amp; 와인파티</span>
                    <span class="big">한자리에서<br><em>여러 분과</em> 차례로<br>대화해요</span>
                </h1>
                <p class="lead" style="font-size:1.06rem;">로테이블은 오프라인에서 <b>1:1 로테이션 소개팅</b>과 <b>와인파티</b>를 직접 운영해요. 턴마다 자리를 옮겨 여러 분을 만나고, 마음에 든 분은 휴대폰으로 몰래 골라요.</p>
                <p class="pill-dark"><span>🤫 100% 비밀 투표</span><span>서로 선택하면 매칭 성사 · 결과는 휴대폰으로</span></p>

                @if (count($nextTwo))
                    <div class="next">
                        <div class="next-head">
                            <span class="tag">📅 다가오는 일정</span>
                            <span style="font-size:.88rem; font-weight:800; color:var(--b700);">지금 신청 받는 중이에요</span>
                        </div>
                        <div class="next-list">
                            @foreach ($nextTwo as $sc)
                                <a class="next-item" href="#ev-{{ $sc['id'] }}">
                                    <small>{{ $sc['type'] === 'wine' ? '🍷' : '💘' }} {{ $sc['type_label'] }}</small>
                                    <b>{{ $sc['month_day'] }} ({{ $sc['weekday'] }}) {{ $sc['time'] }}</b>
                                    <span class="g"><span style="color:var(--male)">🙋‍♂️ {{ $sc['male'] }}</span><span style="color:var(--female)">🙋‍♀️ {{ $sc['female'] }}</span></span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="hero-btns">
                    <a href="#schedule" class="btn btn-jelly">일정 · 라인업 보기</a>
                    <a href="#guide" class="btn btn-line">1분 사용법</a>
                </div>
            </div>

            <div data-aos="fade-up" data-aos-delay="100">
                @if (count($heroPhotos))
                    <div class="sw-box"><div class="swiper photo-swiper js-photos" data-autoplay="3500">
                        <div class="swiper-wrapper">
                            @foreach ($heroPhotos as $src)
                                <div class="swiper-slide"><div class="ph"><img src="{{ $src }}" alt="로테이블 오프라인 현장. 테이블에 마주 앉아 대화하고 있어요" loading="{{ $loop->first ? 'eager' : 'lazy' }}"></div></div>
                            @endforeach
                        </div>
                        <div class="swiper-pagination"></div>
                    </div></div>
                    <p class="caption">로테이블 현장 · 참가자 얼굴은 가렸어요</p>
                @endif
            </div>
        </div>
    </section>

    {{-- ② 숫자 --}}
    <section class="soft" aria-label="숫자로 보는 로테이블">
        <div class="wrap sec" style="padding-top:28px; padding-bottom:28px;">
            <div class="stats">
                <div class="card stat" data-aos="fade-up"><div class="e">🎉</div><b data-count="{{ $totals['events'] }}">0<small>회</small></b><span>진행한 행사</span></div>
                <div class="card stat" data-aos="fade-up" data-aos-delay="80"><div class="e">🙋</div><b data-count="{{ $totals['people'] }}">0<small>명</small></b><span>함께한 분들</span></div>
                <div class="card stat" data-aos="fade-up" data-aos-delay="160"><div class="e">💘</div><b data-count="{{ $totals['adjusted_pairs'] }}">0<small>쌍</small></b><span>누적 매칭</span></div>
                <div class="card stat" data-aos="fade-up" data-aos-delay="240"><div class="e">💞</div><b data-count="{{ $totals['adjusted_match_rate'] }}">0<small>%</small></b><span>매칭 성공률</span></div>
            </div>
        </div>
    </section>

    {{-- ③ 일정 + 라인업 --}}
    <section id="schedule" aria-labelledby="schedule-title">
        <div class="wrap sec">
            <p class="kicker">일정 · 라인업</p>
            <h2 id="schedule-title">이번엔 어떤 분들이 오실까요?</h2>
            <p class="lead">일정마다 지금까지 신청한 분들의 직업 · 나이 · 키를 미리 보여 드려요. 이름과 연락처는 공개하지 않아요. 행사는 <b>최소 4:4 이상</b>으로 진행되고, 인원이 모이지 않으면 취소 · 100% 환불돼요. 자리는 선착순으로 마감돼요.</p>

            {{-- 일정 달력: 일정 있는 날을 누르면 아래 그 일정 카드로 이동 --}}
            <div class="cal-wrap" aria-label="일정 달력">
                @foreach ($calMonths as $cm)
                    <div class="cal" data-aos="fade-up" data-aos-delay="{{ $loop->index * 80 }}">
                        <div class="cal-head"><b>{{ $cm['label'] }}</b><small>{{ $loop->first ? '이번 달' : '다음 달' }}</small></div>
                        <div class="cal-grid">
                            @foreach (['일', '월', '화', '수', '목', '금', '토'] as $i => $w)
                                <div class="cal-dow {{ $i === 0 ? 'sun' : ($i === 6 ? 'sat' : '') }}">{{ $w }}</div>
                            @endforeach
                            @foreach ($cm['cells'] as $cell)
                                @if ($cell === null)
                                    <div></div>
                                @else
                                    @php
                                        $evs = $byDate[$cell['date']] ?? [];
                                        $cls = trim(($cell['dow'] === 0 ? 'sun ' : ($cell['dow'] === 6 ? 'sat ' : '')) . ($cell['past'] ? 'past ' : '') . ($cell['today'] ? 'today ' : '') . (count($evs) ? 'has' : ''));
                                    @endphp
                                    @if (count($evs))
                                        {{-- 날짜를 누르면 그날 첫 일정, 시간 칩을 누르면 그 일정으로 이동 --}}
                                        <div class="cal-day {{ $cls }}" data-go="ev-{{ $evs[0]['id'] }}">
                                            <span class="n">{{ $cell['d'] }}</span>
                                            <span class="evs">
                                                @foreach ($evs as $e)
                                                    <button type="button" class="ev-chip {{ $e['type'] === 'wine' ? 'wine' : '' }}" data-go="ev-{{ $e['id'] }}" aria-label="{{ $cell['d'] }}일 {{ $e['time'] }} {{ $e['type_label'] }} 일정 보기">{{ $e['time'] }}</button>
                                                @endforeach
                                            </span>
                                        </div>
                                    @else
                                        <div class="cal-day {{ $cls }}">
                                            <span class="n">{{ $cell['d'] }}</span>
                                            @foreach ($endedDates[$cell['date']] ?? [] as $en)
                                                <span class="evs"><span class="ev-chip ended">종료</span><span class="ev-stat">{{ $en['people'] }}명 · {{ $en['pairs'] }}쌍</span></span>
                                            @endforeach
                                        </div>
                                    @endif
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="cal-legend"><span><i></i>💘 1:1 로테이션</span><span><i class="wine"></i>🍷 와인파티</span><span>날짜를 누르면 그 일정으로 이동해요</span></div>

            <div class="filter gap" role="tablist" aria-label="행사 유형">
                <button type="button" class="is-on" data-filter="all">전체</button>
                <button type="button" data-filter="one">💘 1:1 로테이션</button>
                <button type="button" data-filter="wine">🍷 와인파티</button>
            </div>

            @if (count($schedules))
                <div class="events" style="margin-top:16px;">
                    @foreach ($schedules as $sc)
                        {{-- 모집 자리: 많은 쪽 인원 + 2 까지 남 · 여 모두 자리를 그리고, 빈 자리는 "모집 중" (예: 남 4 · 여 2 → 6자리씩, 남 2 · 여 4 모집 중) --}}
                        @php $rows = max(count($sc['males']), count($sc['females'])) + 2; @endphp
                        <article class="ev {{ $sc['type'] === 'wine' ? 'is-wine' : '' }}" id="ev-{{ $sc['id'] }}" data-type="{{ $sc['type'] }}" data-aos="fade-up">
                            <div class="ev-top">
                                <div class="ev-date">
                                    <b>{{ $sc['month_day'] }}</b>
                                    <span>{{ $sc['weekday'] }}요일</span>
                                    <small>{{ $sc['time'] }}</small>
                                </div>
                                <div style="min-width:0;">
                                    <span class="ev-type">{{ $sc['type'] === 'wine' ? '🍷' : '💘' }} {{ $sc['type_label'] }}</span>
                                    <h3>{{ $sc['title'] }}</h3>
                                    <div class="ev-meta">📍 선릉역 근처 · 입장은 시작 10분 전부터</div>
                                    <div class="ev-gp">
                                        <span class="gp m">🙋‍♂️ 남 {{ $sc['male'] }}명</span>
                                        <span class="gp f">🙋‍♀️ 여 {{ $sc['female'] }}명</span>
                                    </div>
                                </div>
                                <div class="ev-apply">
                                    @foreach ($platforms[$sc['type']] ?? [] as $pf)
                                        @if ($pf['url'])
                                            <a href="{{ $pf['url'] }}" target="_blank" rel="noopener" style="background:{{ $pf['color'] }}; color:#fff;">{{ $pf['name'] }}에서 신청 ↗</a>
                                        @else
                                            <span class="off" aria-disabled="true">{{ $pf['name'] }} 준비중</span>
                                        @endif
                                    @endforeach
                                </div>
                            </div>

                            {{-- 이 일정의 라인업 --}}
                            <div class="lineup">
                                <div class="lineup-title">👀 라인업 <small>성비에 맞춰 순차 확정 · 당일 1~2명 차이가 날 수 있어요</small></div>
                                    <div class="lu-cols">
                                        @foreach (['m' => ['label' => '🙋‍♂️ 남자', 'list' => $sc['males']], 'f' => ['label' => '🙋‍♀️ 여자', 'list' => $sc['females']]] as $g => $col)
                                            <div class="lu-col {{ $g }}">
                                                <h4><span>{{ $col['label'] }}</span><span>{{ count($col['list']) }} / {{ $rows }}</span></h4>
                                                @php $av = $sc['avg'][$g]; @endphp
                                                <div class="lu-avg">
                                                    <div><small>평균 나이</small><b>{!! $av['age'] !== null ? number_format($av['age']) . '<em>세</em>' : '-' !!}</b></div>
                                                    <div><small>평균 키</small><b>{!! $av['height'] !== null ? number_format($av['height']) . '<em>cm</em>' : '-' !!}</b></div>
                                                </div>
                                                <div class="lu-list">
                                                @for ($i = 0; $i < $rows; $i++)
                                                    @php $p = $col['list'][$i] ?? null; $fold = $i >= $LINEUP_FOLD ? ' is-fold' : ''; @endphp
                                                    @if ($p)
                                                        @php $bits = array_values(array_filter([$p['age'], $p['height']])); @endphp
                                                        <div class="lu-p{{ $fold }}">
                                                            <span class="no">{{ $i + 1 }}</span>
                                                            <div class="t"><b>{{ $p['job'] !== '' ? $p['job'] : '직장인' }}</b><span>{{ $bits ? implode(' · ', $bits) : '프로필 준비 중' }}</span>@if ($p['merit'] !== '')<span class="mr">{{ $p['merit'] }}</span>@endif</div>
                                                        </div>
                                                    @else
                                                        <div class="lu-p wait{{ $fold }}">
                                                            <span class="no" style="opacity:.35;">{{ $i + 1 }}</span>
                                                            <div class="t"><b>모집 중 💗</b><span>지금 신청하면 이 자리!</span></div>
                                                        </div>
                                                    @endif
                                                @endfor
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    @if ($rows > $LINEUP_FOLD)
                                        <button type="button" class="lu-more" data-more>라인업 모두 보기 (남 · 여 {{ $rows }}자리씩) ▼</button>
                                    @endif
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="card" id="scheduleEmpty" style="display:none; margin-top:16px; text-align:center; color:var(--z500); font-weight:700;">이 유형의 예정 일정이 아직 없어요. 곧 열릴 거예요 💌</div>
            @else
                <div class="card gap" style="text-align:center; color:var(--z500); font-weight:700;">지금 열린 일정이 없어요. 곧 새 일정이 올라와요 💌</div>
            @endif
        </div>
    </section>

    {{-- ④ 프로그램 --}}
    <section id="programs" class="soft" aria-labelledby="programs-title">
        <div class="wrap sec">
            <p class="kicker">프로그램</p>
            <h2 id="programs-title">두 가지 방식으로 만나요</h2>
            <p class="lead">한 분씩 깊게 대화하고 싶다면 1:1 로테이션, 편하게 어울리며 분위기를 즐기고 싶다면 와인파티!</p>
            <div class="grid2 gap">
                @foreach ($programs as $key => $pg)
                    <article class="card prog" data-aos="fade-up" data-aos-delay="{{ $loop->index * 80 }}">
                        <h3>{{ $pg['emoji'] }} {{ $pg['title'] }}</h3>
                        <p class="body">{{ $pg['body'] }}</p>
                        @if (count($pg['photos']))
                            <div class="sw-box"><div class="swiper photo-swiper js-photos" data-autoplay="3500">
                                <div class="swiper-wrapper">
                                    @foreach ($pg['photos'] as $src)
                                        <div class="swiper-slide"><div class="ph"><img src="{{ $src }}" alt="{{ $pg['title'] }} 현장" loading="lazy"></div></div>
                                    @endforeach
                                </div>
                                <div class="swiper-pagination"></div>
                            </div></div>
                            <p class="caption">{{ $pg['title'] }} 현장 · 참가자 얼굴은 가렸어요</p>
                        @endif
                        <ol class="flow">
                            @foreach ($pg['flow'] as $step)
                                <li><span class="n">{{ $loop->iteration }}</span><div><b>{{ $step[0] }}</b><span>{{ $step[1] }}</span></div></li>
                            @endforeach
                        </ol>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:18px;">
                            <a href="#schedule" class="btn btn-jelly" data-filter-go="{{ $key }}">일정 보기</a>
                            <a href="{{ $pg['usage'] }}" class="btn btn-line" target="_blank" rel="noopener">사용법 ↗</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ⑤ 서비스 화면 --}}
    <section id="screens" aria-labelledby="screens-title">
        <div class="wrap sec" style="padding-bottom:12px;">
            <p class="kicker">휴대폰 하나로</p>
            <h2 id="screens-title">현장은 이런 화면으로 진행돼요</h2>
            <p class="lead">종이도 앱 설치도 필요 없어요. 만난 상대 확인부터 비밀 선택, 결과까지 휴대폰에서 끝나요.</p>
            <div class="tabs gap" role="tablist" aria-label="화면 유형">
                <button type="button" class="is-on" data-screen="one">💘 1:1 로테이션</button>
                <button type="button" data-screen="wine">🍷 와인파티</button>
            </div>
        </div>
        {{-- 앱 화면 목업: 실제 화면(Home/Votes/Notes/Chats/Games.jsx)과 같은 구성을 HTML 로 그렸다. 값은 모두 지어낸 예시 --}}
        <div class="screen-panel is-on" data-screen-panel="one">
            <div class="mock-row"><div><div class="phone"><div class="scr"><div class="scr-head"><div><b>Rotable</b><small>5회차 1:1 소개팅</small></div><span class="me">🙋‍♂️ 3호</span></div><div class="scr-body"><span class="s-turn">3번 째 로테이션</span><div class="s-card sel"><div class="s-top">👩 7호 <span class="s-chip">ℹ️ 상세</span><span class="s-chip mbti">🔮 MBTI 케미</span><span class="s-check on">✓</span></div><div class="s-tags"><span>회사원</span><span>95년생</span><span>163cm</span><span>INFJ</span></div></div><span class="s-turn">2번 째 로테이션</span><div class="s-card sel"><div class="s-top">👩 4호 <span class="s-chip">ℹ️ 상세</span><span class="s-chip mbti">🔮 MBTI 케미</span><span class="s-check on">✓</span></div><div class="s-tags"><span>디자이너</span><span>94년생</span><span>165cm</span><span>ENFP</span></div></div><span class="s-turn">1번 째 로테이션</span><div class="s-card"><div class="s-top">👩 9호 <span class="s-chip">ℹ️ 상세</span><span class="s-chip mbti">🔮 MBTI 케미</span><span class="s-check">✓</span></div><div class="s-tags"><span>간호사</span><span>96년생</span><span>167cm</span><span>ESTJ</span></div></div><div class="s-save">매칭 선택 저장 (2/3)</div></div><div class="scr-nav"><span class="on"><i>🏠</i>홈</span><span class=""><i>❓</i>질문카드</span><span class=""><i>💝</i>매칭 결과</span><span class=""><i>💌</i>어필</span></div></div></div><div class="screen-cap"><b>만난 상대를 한눈에</b><span>로테이션마다 만난 상대가 쌓여요. 카드를 눌러 바로 매칭 선택!</span></div></div><div><div class="phone"><div class="scr"><div class="scr-head"><div><b>Rotable</b><small>5회차 1:1 소개팅</small></div><span class="me">🙋‍♂️ 3호</span></div><div class="scr-body"><div class="s-h1">🔮 MBTI 케미</div><div class="s-p">나 · ENFP 💗 7호 · INFJ</div><div class="s-score"><div class="s-p">MBTI 궁합 점수</div><b>87<small> / 100점</small></b><div class="s-p" style="color:#3f3f46;">함께 있으면 편하면서도 은근히 설레는 조합이에요 😊</div></div><div class="s-box"><b>👍 좋은 점</b>내 이야기를 차분히 들어 주는 든든한 연인이 돼요.</div><div class="s-box"><b>✌️ 아쉬운 점</b>연락 빈도는 서로 맞춰 가면 좋아요.</div></div><div class="scr-nav"><span class="on"><i>🏠</i>홈</span><span class=""><i>❓</i>질문카드</span><span class=""><i>💝</i>매칭 결과</span><span class=""><i>💌</i>어필</span></div></div></div><div class="screen-cap"><b>MBTI 케미</b><span>나와 상대의 MBTI로 재미로 보는 궁합 점수와 좋은 점 · 아쉬운 점.</span></div></div><div><div class="phone"><div class="scr"><div class="scr-head"><div><b>Rotable</b><small>5회차 1:1 소개팅</small></div><span class="me">🙋‍♂️ 3호</span></div><div class="scr-body"><div class="s-tip"><b>☕ 애프터 신청이 열렸어요</b><br>마지막 로테이션이에요. 만난 상대 중 <b>딱 1명</b>만 선택할 수 있어요.</div><div class="s-card"><div class="s-top">👩 7호 <span class="s-chip">ℹ️ 상세</span><span class="s-chip" style="background:#fef3c7;color:#b45309;">☕ 애프터</span></div><div class="s-tags"><span>회사원</span><span>95년생</span><span>163cm</span></div></div><div class="s-after"><div style="font-size:20px;">☕💘</div><b>7호님과 서로 애프터를 선택했어요!</b><div class="s-p" style="color:#f43f5e;">먼저 연락해서 카페에 함께 가보세요</div><span class="num">010-0000-0000</span></div></div><div class="scr-nav"><span class="on"><i>🏠</i>홈</span><span class=""><i>❓</i>질문카드</span><span class=""><i>💝</i>매칭 결과</span><span class=""><i>💌</i>어필</span></div></div></div><div class="screen-cap"><b>애프터</b><span>매칭과 별개로, 끝나고 커피 · 식사할 딱 1명. 서로 고르면 번호가 공개돼요.</span></div></div><div><div class="phone"><div class="scr"><div class="scr-head"><div><b>Rotable</b><small>5회차 1:1 소개팅</small></div><span class="me">🙋‍♂️ 3호</span></div><div class="scr-body"><div class="s-hero">💗<b>매칭 결과가 나왔어요!</b><span>이번 로테이블에서 4커플이 탄생했어요</span></div><div class="s-ok">💘 축하해요! 1명과 서로 통했어요</div><div class="s-card"><div class="s-top">👩 7호 <span class="s-chip ok">📞 매칭 성공</span></div><div class="s-tags"><span>회사원</span><span>95년생</span><span>163cm</span></div></div><div class="s-phone">📞<div><small>서로 선택했어요! 먼저 연락해 보세요</small>010-0000-0000</div></div><div class="s-box" style="display:flex;align-items:center;gap:8px;">⭐<div><span class="s-p">나를 선택해 준 분</span><b style="color:#b02a4a;font-size:13px;">2명</b></div></div></div><div class="scr-nav"><span class=""><i>🏠</i>홈</span><span class=""><i>❓</i>질문카드</span><span class="on"><i>💝</i>매칭 결과</span><span class=""><i>💌</i>어필</span></div></div></div><div class="screen-cap"><b>매칭 결과</b><span>퇴실 후 10분 안에! 서로 통한 분, 나를 선택한 분의 연락처와 받은 표 수.</span></div></div><div><div class="phone"><div class="scr"><div class="scr-head"><div><b>Rotable</b><small>5회차 1:1 소개팅</small></div><span class="me">🙋‍♂️ 3호</span></div><div class="scr-body"><div class="s-h1">어필 💌</div><div class="s-p">매칭이 이어지지 않은 상대에게 마음을 한 번 전해보세요.</div><div class="s-tabs"><span class="on">받은 어필</span><span>보낸 어필</span></div><div class="s-msg"><b>👩 9호님의 어필 <small>방금</small></b>오늘 대화 즐거웠어요! 제 번호는 010-0000-0000 이에요 :)</div><div class="s-h1" style="margin-top:4px;">어필 보내기</div><div class="s-card"><div class="s-top">👩 4호 <span class="s-chip send">💌 전달</span></div><div class="s-tags"><span>디자이너</span><span>94년생</span></div></div></div><div class="scr-nav"><span class=""><i>🏠</i>홈</span><span class=""><i>❓</i>질문카드</span><span class=""><i>💝</i>매칭 결과</span><span class="on"><i>💌</i>어필</span></div></div></div><div class="screen-cap"><b>어필</b><span>아쉽게 엇갈렸다면, 내 번호표가 보이는 메시지를 딱 한 번 더.</span></div></div></div>
        </div>
        <div class="screen-panel" data-screen-panel="wine">
            <div class="mock-row"><div><div class="phone"><div class="scr"><div class="scr-head"><div><b>Rotable</b><small>로테이블 와인파티</small></div><span class="me">🙋‍♂️ 3호</span></div><div class="scr-body"><div class="s-h1">3호님, 로테이션 기록표예요 👋</div><div class="s-p">만난 상대 카드의 💌 전달로 익명 메시지를 보낼 수 있어요.</div><span class="s-turn">2번 째 로테이션 (2번 테이블)</span><div class="s-card"><div class="s-top">👩 5호 <span class="s-chip">ℹ️ 상세</span><span class="s-chip send">💌 전달</span></div><div class="s-tags"><span>승무원</span><span>94년생</span><span>168cm</span></div></div><div class="s-card"><div class="s-top">👩 10호 <span class="s-chip">ℹ️ 상세</span><span class="s-chip send">💌 전달</span></div><div class="s-tags"><span>유치원교사</span><span>92년생</span><span>160cm</span></div></div><span class="s-turn">1번 째 로테이션 (1번 테이블)</span><div class="s-card"><div class="s-top">👩 2호 <span class="s-chip">ℹ️ 상세</span><span class="s-chip send">💌 전달</span></div><div class="s-tags"><span>사진작가</span><span>93년생</span><span>156cm</span></div></div></div><div class="scr-nav"><span class="on"><i>🏠</i>홈</span><span class=""><i>💬</i>메시지</span><span class=""><i>💝</i>매칭하기</span><span class=""><i>📮</i>요청</span><span class=""><i>🎮</i>게임</span></div></div></div><div class="screen-cap"><b>로테이션 기록표</b><span>테이블마다 만난 분이 정리되고, 마음에 든 분께 익명 메시지를 보내요.</span></div></div><div><div class="phone"><div class="scr"><div class="scr-head"><div><b>Rotable</b><small>로테이블 와인파티</small></div><span class="me">🙋‍♂️ 3호</span></div><div class="scr-body"><div class="s-h1">메시지함 💌</div><div class="s-tabs"><span class="on">받은 메시지</span><span>보낸 메시지</span></div><div class="s-msg"><b>🙈 익명의 상대 <small>21:42</small></b>더 얘기하고 싶어요!</div><div class="s-msg"><b>🙈 익명의 상대 <small>21:30</small></b>2차 가세요?</div><div class="s-msg"><b>🙈 익명의 상대 <small>21:12</small></b>맘에 드시는 분 있으세요?</div></div><div class="scr-nav"><span class=""><i>🏠</i>홈</span><span class="on"><i>💬</i>메시지</span><span class=""><i>💝</i>매칭하기</span><span class=""><i>📮</i>요청</span><span class=""><i>🎮</i>게임</span></div></div></div><div class="screen-cap"><b>익명 메시지함</b><span>누가 보냈는지 모르는 설렘! 받은 · 보낸 메시지를 실시간으로.</span></div></div><div><div class="phone"><div class="scr"><div class="scr-head"><div><b>Rotable</b><small>로테이블 와인파티</small></div><span class="me">🙋‍♂️ 3호</span></div><div class="scr-body"><div class="s-h1">매칭하기 💝</div><div class="s-tip">💘 서로 선택한 상대와만 매칭되어 연락처가 공개돼요.<br>⭐ 매칭이 안 되어도 나를 선택한 표 수는 확인할 수 있어요.</div><div class="s-card sel"><div class="s-top">👩 1호 <span class="s-chip">ℹ️ 상세</span><span class="s-check on">✓</span></div><div class="s-tags"><span>미용사</span><span>91년생</span><span>173cm</span></div></div><div class="s-card sel"><div class="s-top">👩 10호 <span class="s-chip">ℹ️ 상세</span><span class="s-check on">✓</span></div><div class="s-tags"><span>유치원교사</span><span>92년생</span><span>160cm</span></div></div><div class="s-card dim"><div class="s-top">👩 3호 <span class="s-chip">ℹ️ 상세</span><span class="s-check">✓</span></div><div class="s-tags"><span>디자이너</span><span>89년생</span></div></div><div class="s-save">매칭 저장 (2/3)</div></div><div class="scr-nav"><span class=""><i>🏠</i>홈</span><span class=""><i>💬</i>메시지</span><span class="on"><i>💝</i>매칭하기</span><span class=""><i>📮</i>요청</span><span class=""><i>🎮</i>게임</span></div></div></div><div class="screen-cap"><b>매칭하기</b><span>마음에 든 분을 최대 3명까지 비밀로 골라요. 마감 전까지 수정 가능.</span></div></div><div><div class="phone"><div class="scr"><div class="scr-head"><div><b>Rotable</b><small>로테이블 와인파티</small></div><span class="me">🙋‍♂️ 3호</span></div><div class="scr-body"><div class="s-hero">💗<b>매칭 결과가 나왔어요!</b><span>🥂 이번 로테이블에서 3커플이 탄생했어요</span></div><div class="s-ok">💘 축하해요! 1명과 서로 통했어요</div><div class="s-card"><div class="s-top">👩 1호 <span class="s-chip ok">📞 매칭 성공</span></div><div class="s-tags"><span>미용사</span><span>91년생</span><span>173cm</span></div></div><div class="s-phone">📞<div><small>서로 선택했어요! 먼저 연락해 보세요</small>010-0000-0000</div></div><div class="s-box" style="display:flex;align-items:center;gap:8px;">⭐<div><span class="s-p">나를 선택해 준 사람</span><b style="color:#b02a4a;font-size:13px;">4명</b></div></div></div><div class="scr-nav"><span class=""><i>🏠</i>홈</span><span class=""><i>💬</i>메시지</span><span class="on"><i>💝</i>매칭하기</span><span class=""><i>📮</i>요청</span><span class=""><i>🎮</i>게임</span></div></div></div><div class="screen-cap"><b>매칭 결과</b><span>다음 날 오전 발표! 서로 통한 분과 받은 표 수를 알려 드려요.</span></div></div><div><div class="phone"><div class="scr"><div class="scr-head"><div><b>Rotable</b><small>로테이블 와인파티</small></div><span class="me">🙋‍♂️ 3호</span></div><div class="scr-body"><div class="s-h1">🎮 게임하기</div><div class="s-p">테이블에서 함께 즐길 게임을 골라보세요.</div><div class="s-game" style="border-color:#e9d5ff;background:#faf5ff;"><i>🙋</i><div><b>Yes or No</b><small>익명 예/아니오 투표</small></div></div><div class="s-game" style="border-color:#fde68a;background:#fefce8;"><i>🍯</i><div><b>순한맛 이미지게임</b><small>첫인상 지목 몸풀기</small></div></div><div class="s-game" style="border-color:#fbcfe8;background:#fdf2f8;"><i>🌶️</i><div><b>매운맛 이미지게임</b><small>아찔하고 솔직하게</small></div></div><div class="s-game" style="border-color:#bae6fd;background:#f0f9ff;"><i>⚖️</i><div><b>밸런스 게임</b><small>A vs B 취향 알기</small></div></div></div><div class="scr-nav"><span class=""><i>🏠</i>홈</span><span class=""><i>💬</i>메시지</span><span class=""><i>💝</i>매칭하기</span><span class=""><i>📮</i>요청</span><span class="on"><i>🎮</i>게임</span></div></div></div><div class="screen-cap"><b>테이블 미니게임</b><span>로테이션 중 같은 테이블끼리 휴대폰으로 함께 해요.</span></div></div></div>
        </div>
        <p class="mock-hint">👉 옆으로 넘겨 보세요</p>
        <p class="caption" style="padding-bottom:36px;">실제 화면을 옮겨 그린 예시예요. 참가자 정보와 번호는 지어낸 값이에요.</p>
    </section>

    {{-- ⑥ 미니게임 --}}
    <section id="games" class="soft" aria-labelledby="games-title">
        <div class="wrap sec">
            <div class="games">
                <div>
                    <p class="kicker">와인파티 · 테이블 미니게임</p>
                    <h2 id="games-title">어색함은 게임으로 금방 풀려요</h2>
                    <p class="lead">같은 테이블끼리 휴대폰으로 함께 하는 게임이에요. 첫 턴부터 웃음이 터져요.</p>
                    <div class="grid2 gap">
                        @foreach ($games as $gm)
                            <div class="card game" data-aos="fade-up" data-aos-delay="{{ $loop->index * 60 }}">
                                <span class="ico">{{ $gm['emoji'] }}</span>
                                <div><h3>{{ $gm['title'] }}</h3><p>{{ $gm['body'] }}</p><div class="spice">{{ str_repeat('🌶️', $gm['spice']) }}</div></div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div data-aos="zoom-in" style="width:100%;"><div><div class="phone"><div class="scr"><div class="scr-head"><div><b>Rotable</b><small>로테이블 와인파티</small></div><span class="me">🙋‍♂️ 3호</span></div><div class="scr-body"><div class="s-h1">🙋 Yes or No <span class="s-chip" style="float:right;background:#f3e8ff;color:#9333ea;">2번 테이블</span></div><div class="s-tip" style="background:#faf5ff;border-color:#e9d5ff;color:#6b21a8;">💡 같은 테이블끼리 <b>익명</b>으로 투표해요. 누가 뭘 골랐는지는 아무도 몰라요!</div><div class="s-q"><small>🙋 Q5</small><br>지금 이 테이블 말고도<br>눈에 들어오는 사람이 있다</div><div class="s-bar"><span style="flex:3;background:#dbeafe;color:#4338ca;">YES 3</span><span style="flex:1;background:#fee2e2;color:#dc2626;justify-content:flex-end;">1 NO</span></div><div class="s-yn"><span style="border:1.5px solid #93c5fd;color:#6d28d9;"><i>👍</i>YES</span><span style="border:1.5px solid #fda4af;color:#dc2626;"><i>👎</i>NO</span></div><div class="s-save" style="background:#b30f66;">다음 질문 🔀</div></div><div class="scr-nav"><span class=""><i>🏠</i>홈</span><span class=""><i>💬</i>메시지</span><span class=""><i>💝</i>매칭하기</span><span class=""><i>📮</i>요청</span><span class="on"><i>🎮</i>게임</span></div></div></div><div class="screen-cap"><b>Yes or No</b><span>결과가 실시간으로 모여요. 솔직하게 눌러 보세요!</span></div></div></div>
            </div>
        </div>
    </section>

    {{-- ⑦ 사용법 --}}
    <section id="guide" aria-labelledby="guide-title">
        <div class="wrap sec">
            <p class="kicker">사용법</p>
            <h2 id="guide-title">처음이어도 1분이면 충분해요</h2>
            <p class="lead">앱 설치는 필요 없어요. 행사장에서 QR코드를 카메라로 찍으면 바로 시작돼요. 미리 보고 오면 훨씬 수월해요.</p>
            <div class="grid4 gap">
                <a class="card guide-card is-demo" href="{{ route('public.demo') }}" target="_blank" rel="noopener" data-aos="fade-up">
                    <span class="e">👆</span><h3>직접 해보기 (1:1)</h3><p>실제 화면처럼 눌러 보며 매칭 선택 · 애프터 · 어필을 연습해요. 저장되지 않아요.</p><span class="btn">체험 시작 ↗</span>
                </a>
                <a class="card guide-card" href="{{ route('public.usage', ['type' => 'solo']) }}" target="_blank" rel="noopener" data-aos="fade-up" data-aos-delay="60">
                    <span class="e">💘</span><h3>1:1 로테이션 사용법</h3><p>입장등록부터 매칭 선택 · 애프터 · 결과 · 어필까지 그림으로 정리했어요.</p><span class="btn btn-line">사용법 보기 ↗</span>
                </a>
                <a class="card guide-card" href="{{ route('public.usage', ['type' => 'wine']) }}" target="_blank" rel="noopener" data-aos="fade-up" data-aos-delay="120">
                    <span class="e">🍷</span><h3>와인파티 사용법</h3><p>테이블 확인 · 익명 메시지 · 게임 · 매칭하기를 순서대로 알려 드려요.</p><span class="btn btn-line">사용법 보기 ↗</span>
                </a>
                <div class="card guide-card" data-aos="fade-up" data-aos-delay="180">
                    <span class="e">📲</span><h3>앱 설치 없이 QR 하나로</h3><p>행사장 QR → 입장등록 → 바로 시작! 번호표와 휴대폰 번호 · 비밀번호 4자리만 있으면 돼요.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ⑧ 걱정 --}}
    <section class="soft" aria-labelledby="worries-title">
        <div class="wrap sec">
            <h2 id="worries-title">이런 걱정, 로테이블이 덜어 드려요</h2>
            <dl class="grid2 gap">
                @foreach ($worries as $w)
                    <div class="card worry" data-aos="fade-up"><dt>💭 {{ $w['q'] }}</dt><dd>{{ $w['a'] }}</dd></div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- ⑨ 운영진 --}}
    <section aria-labelledby="crew-title">
        <div class="wrap sec">
            <p class="kicker">로테이블 운영진</p>
            <h2 id="crew-title">운영도, 개발도 로테이블이 직접 해요</h2>
            <p class="lead">현장을 진행하는 사람들이 휴대폰 서비스까지 직접 만들었어요. 그래서 현장에 꼭 필요한 기능만 담았어요.</p>
            <div class="grid4 gap">
                @foreach ($crew as $c)
                    <article class="card crew-card" data-aos="fade-up" data-aos-delay="{{ $loop->index * 60 }}">
                        <span class="num">{{ sprintf('%02d', $loop->iteration) }}</span><h3>{{ $c['title'] }}</h3><p>{{ $c['body'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ⑩ 안심 · 준비물 --}}
    <section id="safety" class="soft" aria-labelledby="safety-title">
        <div class="wrap sec">
            <p class="kicker">안심 · 준비물</p>
            <h2 id="safety-title">진지하게 인연을 찾는 분들만 모여요</h2>
            <p class="lead">입장할 때 운영진이 한 분씩 확인하고, 현장 규칙으로 모두가 편한 자리를 지켜요.</p>
            {{-- 참여 조건 · 준비물: 상세페이지(_detailSample) 의 "참여 조건 · 자격요건 · 준비물"과 같은 내용. 나이 범위는 회차마다 달라 상세페이지에서 안내한다 --}}
            <article class="card gap">
                <h3 style="margin:0; font-size:1.15rem; font-weight:800;">참여 조건</h3>
                <ul class="flow" style="margin-top:12px;">
                    <li><span class="n">✓</span><div><b>미혼이신 분</b><span>돌싱 · 기혼은 참여가 어려워요</span></div></li>
                    <li><span class="n">✓</span><div><b>안정적인 직업과 경제력을 갖추신 분</b><span>신분 · 재직 확인에 협조해 주세요</span></div></li>
                    <li><span class="n">✓</span><div><b>진지하게 좋은 인연을 찾는 분</b><span>서로를 존중하며 매너 있게 대화할 수 있는 분</span></div></li>
                    <li><span class="n">✓</span><div><b>나이 조건은 회차마다 달라요</b><span>신청 페이지(문토 · 프립)의 참여 조건을 확인해 주세요</span></div></li>
                </ul>
            </article>
            <div class="grid2" style="margin-top:16px;">
                <article class="card join-card m"><h3>🙋‍♂️ 남성</h3><ul><li>신장 173cm 이상</li><li>대기업 · 공기업 · 전문직 우선 승인</li><li>준비물: 신분증 + 재직 확인 서류(명함 · 사원증 · 재직증명서 중 1)</li><li>직업 확인이 안 되면 현장에 와도 참여가 어려워요</li></ul></article>
                <article class="card join-card f"><h3>🙋‍♀️ 여성</h3><ul><li>밝고 단정한 분위기 · 대화 매너가 좋은 분</li><li>안정적으로 경제 활동을 하고 계신 분</li><li>준비물: 신분증</li></ul></article>
            </div>
            <p class="caption" style="text-align:left;">📱 모든 진행이 스마트폰으로 이뤄지니 넉넉히 충전해 와 주세요. 자격요건은 신청자 현황에 따라 조정될 수 있어요.</p>
            <div class="grid2" style="margin-top:16px;">
                <article class="card">
                    <h3 style="margin:0; font-size:1.15rem; font-weight:800;">이렇게 지켜요</h3>
                    <ul class="flow" style="margin-top:14px;">
                        <li><span class="n">1</span><div><b>신분 · 직장 확인</b><span>입장 때 신분증, 남성분은 재직 서류까지 확인해요</span></div></li>
                        <li><span class="n">2</span><div><b>100% 비밀 투표</b><span>와인파티는 서로 선택한 상대에게만 공유돼요. 1:1은 내가 고른 분께 내 연락처가 갈 수 있어 신중하게 골라 주세요</span></div></li>
                        <li><span class="n">3</span><div><b>연락처는 매칭 결과로만</b><span>투표 결과와 연락처는 매칭 결과 외에는 어디에도 공개하지 않아요</span></div></li>
                        <li><span class="n">4</span><div><b>정보는 행사 후 폐기</b><span>입력한 개인정보는 마감 후 안전하게 지워요</span></div></li>
                    </ul>
                </article>
                <article class="card rules">
                    <h3>현장 매너 약속</h3>
                    <ul>
                        <li><b>서로 존중하며 대화해요</b><span>무례한 언행은 바로 제지되고 퇴장될 수 있어요.</span></li>
                        <li><b>시작 시간을 지켜요</b><span>10분 이상 지각하면 입장이 제한될 수 있고, 중간 퇴장은 어려워요. 늦으면 꼭 미리 알려 주세요.</span></li>
                        <li><b>신분 · 직업을 속이지 않아요</b><span>속이거나 비매너 행동을 하면 환불 없이 입장 제한 또는 퇴장될 수 있어요.</span></li>
                        <li><b>과음 · 난동은 퇴장</b><span>와인파티에서도 편안한 분위기를 함께 지켜 주세요.</span></li>
                        <li><b>시설은 소중히</b><span>시설 · 집기 파손 시 배상 책임이 있어요.</span></li>
                    </ul>
                </article>
            </div>
        </div>
    </section>

    {{-- ⑪ 후기 --}}
    @if (count($images['reviews']))
        <section id="reviews" aria-labelledby="reviews-title">
            <div class="wrap sec" style="padding-bottom:16px;">
                <p class="kicker">참가 후기</p>
                <h2 id="reviews-title">다녀온 분들의 진짜 후기</h2>
                <p class="lead">참가한 분들이 직접 남긴 후기 캡처예요. 이름과 프로필 사진은 가렸어요.</p>
            </div>
            <div class="wrap" style="padding-bottom:40px;">
                <div class="sw-box"><div class="swiper photo-swiper js-photos" data-autoplay="6000" data-per-view="reviews">
                    <div class="swiper-wrapper">
                        @foreach ($images['reviews'] as $src)
                            <div class="swiper-slide"><div class="ph is-contain"><img src="{{ $src }}" alt="로테이블 참가 후기 {{ $loop->iteration }}" loading="lazy"></div></div>
                        @endforeach
                    </div>
                    <div class="swiper-pagination"></div>
                </div></div>
            </div>
        </section>
    @endif

    {{-- ⑫ 온라인 소개 --}}
    <section class="soft" aria-label="온라인 소개팅">
        <div class="wrap sec">
            <div class="promo" data-aos="fade-up">
                <span class="ico">💌</span>
                <div class="txt">
                    <p class="kicker" style="font-size:.78rem;">로테이블 온라인</p>
                    <h3>시간이 안 맞는다면, 운영진이 직접 소개해 드려요</h3>
                    <p>오프라인을 운영하는 같은 운영진이 내 선호 조건에 맞는 분을 골라 온라인으로 소개해요.</p>
                </div>
                <a href="https://online.rotable.kr/" class="btn btn-jelly" target="_blank" rel="noopener">온라인 소개팅 보기 ↗</a>
            </div>
        </div>
    </section>

    {{-- ⑬ FAQ --}}
    <section id="faq" aria-labelledby="faq-title">
        <div class="wrap sec faq-wrap">
            <h2 id="faq-title" style="margin-top:0;">자주 묻는 질문</h2>
            <div class="faq">
                @foreach ($faqs as $f)
                    <details><summary>{{ $f['q'] }}</summary><p>{{ $f['a'] }}</p></details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ⑭ 마지막 --}}
    <section class="soft">
        <div class="wrap sec">
            <div class="final" data-aos="zoom-in">
                <h2>다음 설렘의 주인공은<br>바로 당신이에요 💘</h2>
                <p class="lead" style="margin-left:auto; margin-right:auto;">마음에 드는 날을 골라 가볍게 신청해 보세요.</p>
                <div class="btns">
                    <a href="#schedule" class="btn btn-jelly">📅 일정 · 라인업 보기</a>
                    <a href="#guide" class="btn btn-line">1분 사용법</a>
                </div>
            </div>
        </div>
    </section>
</main>

<footer>
    <div class="wrap">
        <a href="#top" class="brand" style="font-size:1rem;"><img src="{{ asset('images/logo-sm.png') }}" alt="" style="height:30px; width:30px;"><span>Rotable</span></a>
        <div style="display:flex; flex-wrap:wrap; gap:4px 14px;">
            <a href="https://online.rotable.kr/" target="_blank" rel="noopener">로테이블 온라인</a>
            <span>📍 선릉역 근처</span>
            <span>© {{ now()->year }} ROTABLE</span>
        </div>
    </div>
</footer>

{{-- 모바일 하단 고정 버튼 --}}
<div class="mo-bar">
    <div class="in">
        <a href="#guide" class="btn btn-line">1분 사용법</a>
        <a href="#schedule" class="btn btn-jelly">일정 · 신청</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script>
(function () {
    'use strict';

    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (window.AOS) { AOS.init({ once: true, duration: 600, offset: 30, disable: reduce }); }

    // 슬라이드: 현장 사진(자동) · 서비스 화면(가운데 정렬) · 후기(글을 읽을 수 있게 느리게)
    if (window.Swiper) {
        // online PhotoSwiper 와 같은 설정: 끝에서 처음으로 되감기(rewind), 사진 사이 12px, 모바일 1장 (후기는 PC 2 · 3장)
        document.querySelectorAll('.js-photos').forEach(function (el) {
            var delay = parseInt(el.getAttribute('data-autoplay'), 10);
            new Swiper(el, {
                rewind:        true,
                spaceBetween:  12,
                slidesPerView: 1,
                breakpoints:   el.getAttribute('data-per-view') === 'reviews' ? { 768: { slidesPerView: 2 }, 1024: { slidesPerView: 3 } } : undefined,
                autoplay:      (reduce || !delay) ? false : { delay: delay, disableOnInteraction: false, pauseOnMouseEnter: true },
                pagination:    { el: el.querySelector('.swiper-pagination'), clickable: true },
                a11y:          { prevSlideMessage: '이전 사진', nextSlideMessage: '다음 사진', paginationBulletMessage: '@{{index}}번째 사진' },
            });
        });
    }

    // 서비스 화면 탭
    document.querySelectorAll('[data-screen]').forEach(function (b) {
        b.addEventListener('click', function () {
            var key = b.getAttribute('data-screen');
            document.querySelectorAll('[data-screen]').forEach(function (x) { x.classList.toggle('is-on', x === b); });
            document.querySelectorAll('[data-screen-panel]').forEach(function (p) { p.classList.toggle('is-on', p.getAttribute('data-screen-panel') === key); });
            var row = document.querySelector('[data-screen-panel="' + key + '"] .mock-row');
            if (row) { row.scrollLeft = 0; }
        });
    });

    // 숫자 올라가는 효과
    function runCount(el) {
        var target = parseInt(el.getAttribute('data-count'), 10) || 0;
        var unit   = el.querySelector('small') ? el.querySelector('small').outerHTML : '';
        if (reduce) { el.innerHTML = target.toLocaleString('ko-KR') + unit; return; }
        var start = null;
        function tick(ts) {
            if (!start) { start = ts; }
            var p = Math.min(1, (ts - start) / 1100);
            el.innerHTML = Math.round(target * (1 - Math.pow(1 - p, 3))).toLocaleString('ko-KR') + unit;
            if (p < 1) { requestAnimationFrame(tick); }
        }
        requestAnimationFrame(tick);
    }
    var counters = document.querySelectorAll('[data-count]');
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) { if (e.isIntersecting) { runCount(e.target); io.unobserve(e.target); } });
        }, { threshold: .4 });
        counters.forEach(function (el) { io.observe(el); });
    } else {
        counters.forEach(runCount);
    }

    // 일정 필터
    var cards = document.querySelectorAll('.ev');
    function setFilter(type) {
        document.querySelectorAll('.filter button').forEach(function (b) { b.classList.toggle('is-on', b.getAttribute('data-filter') === type); });
        var shown = 0;
        cards.forEach(function (c) {
            var on = type === 'all' || c.getAttribute('data-type') === type;
            c.style.display = on ? '' : 'none';
            if (on) { shown++; }
        });
        var empty = document.getElementById('scheduleEmpty');
        if (empty) { empty.style.display = shown ? 'none' : ''; }
    }
    document.querySelectorAll('.filter button').forEach(function (b) { b.addEventListener('click', function () { setFilter(b.getAttribute('data-filter')); }); });
    document.querySelectorAll('[data-filter-go]').forEach(function (a) { a.addEventListener('click', function () { setFilter(a.getAttribute('data-filter-go')); }); });

    // 달력: 일정 있는 날을 누르면 전체 필터로 바꾸고 그 일정 카드로 스크롤 + 잠깐 강조
    document.querySelectorAll('[data-go]').forEach(function (b) {
        b.addEventListener('click', function (e) {
            e.stopPropagation(); // 시간 칩을 누르면 바깥 날짜 칸(첫 일정)으로 가지 않게
            var card = document.getElementById(b.getAttribute('data-go'));
            if (!card) { return; }
            if (card.style.display === 'none') { setFilter('all'); }
            card.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
            card.classList.remove('is-flash');
            void card.offsetWidth;
            card.classList.add('is-flash');
        });
    });

    // 라인업 모두 보기 / 접기
    document.querySelectorAll('[data-more]').forEach(function (b) {
        var label = b.textContent;
        b.addEventListener('click', function () {
            var box  = b.closest('.lineup');
            var open = !box.classList.contains('is-open');
            box.classList.toggle('is-open', open);
            b.textContent = open ? '접기 ▲' : label;
            if (!open) { box.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
        });
    });

    // 구역 바로가기: 지금 보는 구역 표시 + 칩을 가로 스크롤로 따라가게
    var links = Array.prototype.slice.call(document.querySelectorAll('.secnav a'));
    var head  = document.querySelector('header.top');
    function onScroll() {
        var cur = null;
        links.forEach(function (a) {
            var sec = document.querySelector(a.getAttribute('href'));
            if (sec && sec.getBoundingClientRect().top < head.offsetHeight + 40) { cur = a; }
        });
        links.forEach(function (a) { a.classList.toggle('is-on', a === cur); });
        if (cur && cur.parentNode) {
            var row = cur.parentNode;
            if (cur.offsetLeft < row.scrollLeft || cur.offsetLeft + cur.offsetWidth > row.scrollLeft + row.clientWidth) {
                row.scrollTo({ left: cur.offsetLeft - 16, behavior: 'smooth' });
            }
        }
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
})();
</script>
</body>
</html>
