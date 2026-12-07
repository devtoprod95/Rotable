@extends('layouts.app')

@section('title', '이모지 모음')

@section('content')
{{--
    자주 쓰는 이모지 모음. 이모지를 누르면 바로 클립보드에 복사된다.
    - 분류별 목록 + 키워드 검색(분류명/키워드)
    - 최근 복사한 이모지는 브라우저(localStorage)에만 저장한다. (서버/DB 저장 없음)
--}}
<style>
    .emoji-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(52px, 1fr)); gap: .35rem; }
    .emoji-btn  { font-size: 1.6rem; line-height: 1; padding: .55rem 0; border: 1px solid var(--tblr-border-color, #e6e7e9); border-radius: .5rem; background: #fff; cursor: pointer; }
    .emoji-btn:hover  { background: #fff0f6; border-color: #f783ac; }
    .emoji-btn:active { transform: scale(.92); }
    .emoji-toast { position: fixed; left: 50%; bottom: 2rem; transform: translateX(-50%); z-index: 2000; display: none; }
</style>

<div class="row row-cards mt-2">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex align-items-center flex-wrap gap-2">
                <h3 class="card-title mb-0"><i class="ti ti-mood-smile text-pink me-1"></i> 이모지 모음</h3>
                <span class="text-muted fs-5 d-none d-md-inline">— 누르면 바로 복사돼요. 채팅방 공지·멘트에 붙여넣어 쓰세요.</span>
            </div>

            <div class="card-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <input type="search" id="emojiSearch" class="form-control" placeholder="검색 (예: 하트, 와인, 박수)" autocomplete="off">
                    </div>
                </div>

                <div id="emojiSections"></div>
                <div id="emojiEmpty" class="text-center text-muted py-5" style="display:none;">검색 결과가 없습니다.</div>
            </div>
        </div>
    </div>
</div>

<div class="alert alert-success emoji-toast py-2 px-3 mb-0" id="emojiToast" role="status"></div>

<script>
    (function () {
        // 분류 → [이모지, 검색 키워드] 목록. (새 이모지는 여기에만 추가)
        var GROUPS = [
            { name: '최근 사용', key: 'recent', items: [] },
            { name: '하트·연애', items: [
                ['💘', '하트 화살 큐피드 사랑'], ['💌', '편지 러브레터 사랑'], ['💕', '하트 두개 사랑'], ['💞', '하트 회전 사랑'],
                ['💓', '하트 두근 심장'], ['💗', '하트 두근 커지는'], ['💖', '하트 반짝 사랑'], ['💝', '하트 선물 리본'],
                ['❤️', '빨강 하트'], ['🧡', '주황 하트'], ['💛', '노랑 하트'], ['💚', '초록 하트'],
                ['💙', '파랑 하트'], ['💜', '보라 하트'], ['🤍', '하양 하트'], ['🩷', '분홍 하트'],
                ['😍', '반함 하트눈 사랑'], ['🥰', '하트 얼굴 사랑'], ['😘', '키스 뽀뽀 하트'], ['💑', '커플 연인'],
                ['👩‍❤️‍👨', '커플 연인 남녀'], ['💏', '키스 커플'], ['🌹', '장미 꽃 사랑'], ['💍', '반지 결혼']
            ] },
            { name: '표정', items: [
                ['😊', '미소 웃음 행복'], ['😄', '웃음 활짝'], ['😁', '웃음 이빨'], ['😆', '크게 웃음'],
                ['😂', '눈물 웃음 ㅋㅋ'], ['🤣', '빵터짐 ㅋㅋ'], ['🙂', '미소'], ['😉', '윙크'],
                ['😌', '안도 편안'], ['😎', '선글라스 멋짐'], ['🤗', '포옹 환영'], ['🤭', '쿡쿡 비밀'],
                ['🥹', '감동 눈물'], ['🥺', '부탁 간절'], ['😅', '민망 땀'], ['😳', '당황 부끄'],
                ['🤔', '생각 고민'], ['😴', '졸림 잠'], ['😢', '슬픔 눈물'], ['😭', '대성통곡'],
                ['😥', '아쉬움 걱정'], ['😮', '놀람'], ['🤩', '감탄 반짝 눈'], ['🥳', '파티 축하']
            ] },
            { name: '고양이·냥냥', items: [
                ['🐱', '고양이 냥 얼굴'], ['🐈', '고양이 냥'], ['🐈‍⬛', '검은 고양이 냥'], ['😺', '고양이 웃음 냥'],
                ['😸', '고양이 활짝 웃음 냥'], ['😹', '고양이 눈물 웃음 냥'], ['😻', '고양이 하트눈 반함 냥'], ['😼', '고양이 능글 냥'],
                ['😽', '고양이 뽀뽀 키스 냥'], ['🙀', '고양이 깜짝 놀람 냥'], ['😿', '고양이 눈물 슬픔 냥'], ['😾', '고양이 화남 삐침 냥'],
                ['🐾', '발자국 고양이 강아지 냥'], ['🧶', '털실 고양이 장난감'], ['🐟', '물고기 생선 고양이'], ['🥛', '우유 고양이'],
                ['🐠', '열대어 물고기 생선'], ['🍣', '초밥 생선 고양이'], ['📦', '상자 택배 고양이'], ['🛏️', '침대 잠 고양이'],
                ['😴', '졸림 잠 낮잠 냥'], ['💤', '쿨쿨 잠 낮잠'], ['🥱', '하품 졸림 냥'], ['🫶', '손하트 사랑 냥']
            ] },
            { name: '애교·귀여움', items: [
                ['🥺', '부탁 애교 간절 잉'], ['🥹', '감동 눈물 애교'], ['😚', '뽀뽀 눈감음 애교'], ['😙', '휘파람 뽀뽀'],
                ['😗', '뽀뽀 입술'], ['😋', '맛있다 냠냠'], ['😛', '메롱 혀'], ['😜', '윙크 메롱 장난'],
                ['😝', '메롱 장난 얼굴'], ['🤪', '장난 엉뚱'], ['😏', '능글 씨익'], ['☺️', '수줍 미소 귀여움'],
                ['🫣', '훔쳐봄 부끄 슬쩍'], ['🫠', '녹아내림 부끄'], ['🥴', '어질 헤롱'], ['😵‍💫', '어지러움 빙글'],
                ['🤤', '침 군침 맛있'], ['🫢', '입가림 헉 놀람'], ['😳', '당황 부끄 볼빨개'], ['😖', '찡그림 으아'],
                ['🥲', '웃으며 눈물 뭉클'], ['🙃', '거꾸로 얼굴 장난'], ['😇', '천사 착함'], ['😈', '악마 장난 능글']
            ] },
            { name: '동물', items: [
                ['🐰', '토끼 깡총'], ['🐇', '토끼'], ['🐶', '강아지 멍멍'], ['🐕', '강아지 개'],
                ['🐩', '푸들 강아지'], ['🦮', '안내견 강아지'], ['🐕‍🦺', '서비스견 강아지'], ['🐹', '햄스터'],
                ['🐭', '쥐 생쥐'], ['🐁', '쥐'], ['🐀', '쥐'], ['🐻', '곰'],
                ['🐻‍❄️', '북극곰'], ['🧸', '곰인형 테디베어 인형'], ['🐼', '판다'], ['🐨', '코알라'],
                ['🦊', '여우'], ['🐺', '늑대'], ['🐯', '호랑이'], ['🐅', '호랑이'],
                ['🦁', '사자'], ['🐆', '표범'], ['🐷', '돼지 꿀꿀'], ['🐽', '돼지 코'],
                ['🐮', '소 젖소'], ['🐂', '황소'], ['🐴', '말'], ['🦄', '유니콘 마법'],
                ['🦓', '얼룩말'], ['🦌', '사슴'], ['🦒', '기린'], ['🐘', '코끼리'],
                ['🦛', '하마'], ['🦏', '코뿔소'], ['🐪', '낙타'], ['🐑', '양'],
                ['🐐', '염소'], ['🐵', '원숭이'], ['🙈', '원숭이 눈가림 부끄'], ['🙉', '원숭이 귀막음'],
                ['🙊', '원숭이 입막음 비밀'], ['🦍', '고릴라'], ['🐸', '개구리'], ['🐢', '거북이'],
                ['🦎', '도마뱀'], ['🐍', '뱀'], ['🐊', '악어'], ['🦖', '공룡'],
                ['🦕', '공룡'], ['🐥', '병아리 삐약'], ['🐤', '병아리 아기 새'], ['🐣', '부화 병아리 알'],
                ['🐔', '닭'], ['🐓', '수탉'], ['🐧', '펭귄'], ['🐦', '새'],
                ['🕊️', '비둘기 평화'], ['🦆', '오리 꽥'], ['🦢', '백조'], ['🦉', '부엉이'],
                ['🦜', '앵무새'], ['🦩', '플라밍고'], ['🦚', '공작'], ['🦅', '독수리'],
                ['🦦', '수달'], ['🦥', '나무늘보 느릿'], ['🦔', '고슴도치'], ['🐿️', '다람쥐'],
                ['🦫', '비버'], ['🦨', '스컹크'], ['🦘', '캥거루'], ['🦡', '오소리'],
                ['🐳', '고래'], ['🐋', '고래'], ['🐬', '돌고래'], ['🦭', '물범 바다표범'],
                ['🐟', '물고기'], ['🐠', '열대어'], ['🐡', '복어'], ['🦈', '상어'],
                ['🐙', '문어'], ['🦑', '오징어'], ['🦐', '새우'], ['🦞', '랍스터'],
                ['🦀', '게'], ['🐚', '조개 소라'], ['🐌', '달팽이'], ['🦋', '나비'],
                ['🐛', '애벌레'], ['🐝', '벌 꿀벌'], ['🐞', '무당벌레 행운'], ['🪲', '딱정벌레']
            ] },
            { name: '귀여운 소품', items: [
                ['🎀', '리본 핑크 귀여움'], ['🧸', '곰인형 테디베어 인형'], ['🍭', '막대사탕 캔디'], ['🍬', '사탕 캔디'],
                ['🍡', '경단 디저트'], ['🍦', '아이스크림 소프트'], ['🍨', '아이스크림 빙수'], ['🍩', '도넛'],
                ['🍪', '쿠키 과자'], ['🧁', '컵케이크'], ['🍑', '복숭아'], ['🍒', '체리 버찌'],
                ['🍋', '레몬'], ['🍯', '꿀 꿀단지'], ['🫧', '비눗방울 거품'], ['🪄', '마법 지팡이'],
                ['🔮', '수정구 운명 마법'], ['🧿', '부적 행운'], ['💐', '꽃다발 부케'], ['🪻', '라벤더 꽃'],
                ['🌺', '히비스커스 꽃'], ['🌻', '해바라기'], ['🧁', '컵케이크'], ['🍰', '케이크 디저트'],
                ['🍓', '딸기'], ['🍉', '수박'], ['🍊', '귤 오렌지'], ['🍎', '사과']
            ] },
            { name: '손·제스처', items: [
                ['👍', '좋아요 엄지 최고'], ['👏', '박수 짝짝'], ['🙌', '만세 환호'], ['🙏', '부탁 감사 기도'],
                ['🤝', '악수 협력'], ['👋', '안녕 인사 손'], ['✌️', '브이 평화'], ['🤞', '행운 손가락'],
                ['👌', '오케이'], ['🫶', '손하트 사랑'], ['💪', '힘 응원 근육'], ['👀', '눈 구경 확인'],
                ['👉', '오른쪽 가리킴'], ['👇', '아래 가리킴'], ['☝️', '위 가리킴 하나'], ['🫡', '경례 확인']
            ] },
            { name: '와인·음식', items: [
                ['🍷', '와인 잔 레드'], ['🥂', '건배 샴페인 축하'], ['🍾', '샴페인 병 파티'], ['🍸', '칵테일'],
                ['🍹', '음료 칵테일'], ['🍺', '맥주'], ['🍻', '건배 맥주'], ['🥃', '위스키 술'],
                ['☕', '커피 카페'], ['🧋', '버블티 음료'], ['🧀', '치즈 안주'], ['🍇', '포도 와인'],
                ['🍓', '딸기'], ['🍰', '케이크 디저트'], ['🍫', '초콜릿'], ['🍕', '피자']
            ] },
            { name: '파티·축하', items: [
                ['🎉', '축하 파티 폭죽'], ['🎊', '축하 색종이'], ['🎈', '풍선 파티'], ['🎁', '선물'],
                ['🎶', '음악 노래'], ['🎵', '음표 음악'], ['✨', '반짝 별 빛'], ['🌟', '별 반짝'],
                ['⭐', '별'], ['💫', '별 어지러움 반짝'], ['🔥', '불 열정 핫'], ['💯', '백점 완벽'],
                ['🏆', '트로피 우승'], ['🎯', '과녁 목표'], ['🪩', '미러볼 디스코 파티'], ['🕺', '춤 댄스']
            ] },
            { name: '안내·표시', items: [
                ['📍', '장소 위치 핀'], ['📌', '핀 고정 공지'], ['📢', '확성기 공지 안내'], ['📣', '메가폰 공지'],
                ['🔔', '알림 종'], ['📅', '날짜 달력'], ['🕑', '시계 시간 두시'], ['⏰', '알람 시간'],
                ['⏳', '모래시계 대기'], ['📱', '핸드폰 스마트폰'], ['💬', '말풍선 대화 채팅'], ['📝', '메모 작성'],
                ['✅', '체크 완료 확인'], ['☑️', '체크박스'], ['❌', '엑스 금지 취소'], ['⭕', '동그라미 정답'],
                ['⚠️', '주의 경고'], ['❗', '느낌표 중요'], ['❓', '물음표 질문'], ['🚫', '금지'],
                ['🚪', '문 입장'], ['🪪', '신분증'], ['🔒', '잠금 비공개 비밀'], ['🤫', '쉿 비밀']
            ] },
            { name: '기호·장식', items: [
                ['▶️', '재생 화살표'], ['➡️', '오른쪽 화살표'], ['⬅️', '왼쪽 화살표'], ['⬆️', '위 화살표'],
                ['⬇️', '아래 화살표'], ['🔸', '주황 다이아 점'], ['🔹', '파랑 다이아 점'], ['▪️', '작은 네모 점'],
                ['•', '점 불릿'], ['·', '가운뎃점'], ['—', '줄 대시'], ['～', '물결'],
                ['♥', '검정 하트 기호'], ['♡', '빈 하트 기호'], ['★', '검정 별 기호'], ['☆', '빈 별 기호'],
                ['※', '참고 표시'], ['◆', '다이아 기호'], ['◇', '빈 다이아 기호'], ['■', '네모 기호'],
                ['□', '빈 네모 기호'], ['●', '동그라미 기호'], ['○', '빈 동그라미 기호'], ['【】', '괄호 대괄호']
            ] },
            { name: '사람·자연', items: [
                ['🙋‍♀️', '손듦 여자 참가자'], ['🙋‍♂️', '손듦 남자 참가자'], ['👩', '여자'], ['👨', '남자'],
                ['🧑‍🤝‍🧑', '사람들 모임'], ['👫', '남녀 커플'], ['🌸', '벚꽃 꽃'], ['🌷', '튤립 꽃'],
                ['🌼', '꽃'], ['🌙', '달 밤'], ['☀️', '해 햇빛 맑음'], ['🌈', '무지개'],
                ['☁️', '구름'], ['❄️', '눈 겨울'], ['🍀', '네잎클로버 행운'], ['🌿', '풀 잎 초록']
            ] }
        ];

        var RECENT_KEY = 'rotable.emoji.recent';
        var RECENT_MAX = 24;

        var sectionsEl = document.getElementById('emojiSections');
        var emptyEl    = document.getElementById('emojiEmpty');
        var searchEl   = document.getElementById('emojiSearch');
        var toastEl    = document.getElementById('emojiToast');
        var toastTimer = null;

        function loadRecent() {
            try {
                var v = JSON.parse(localStorage.getItem(RECENT_KEY) || '[]');
                return Array.isArray(v) ? v : [];
            } catch (e) {
                return [];
            }
        }
        function saveRecent(emoji) {
            var list = loadRecent().filter(function (e) { return e !== emoji; });
            list.unshift(emoji);
            try { localStorage.setItem(RECENT_KEY, JSON.stringify(list.slice(0, RECENT_MAX))); } catch (e) { /* 저장 불가 시 무시 */ }
        }

        // 클립보드 복사 (clipboard API 불가 시 선택 복사로 대체)
        async function copyText(text) {
            try {
                await navigator.clipboard.writeText(text);
            } catch (e) {
                var ta = document.createElement('textarea');
                ta.value = text;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
            }
        }

        function showToast(text) {
            toastEl.textContent = text;
            toastEl.style.display = 'block';
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function () { toastEl.style.display = 'none'; }, 1200);
        }

        function render() {
            var q = searchEl.value.trim().toLowerCase();
            sectionsEl.innerHTML = '';
            var shown = 0;

            GROUPS.forEach(function (group) {
                var items = group.key === 'recent'
                    ? loadRecent().map(function (e) { return [e, '']; })
                    : group.items;

                if (q) {
                    // 검색 중에는 '최근 사용'을 숨기고, 분류명/키워드 일치 항목만 보여준다.
                    if (group.key === 'recent') { return; }
                    var byGroup = group.name.toLowerCase().indexOf(q) !== -1;
                    items = items.filter(function (it) { return byGroup || it[1].toLowerCase().indexOf(q) !== -1; });
                }
                if (!items.length) { return; }
                shown += items.length;

                var wrap  = document.createElement('div');
                wrap.className = 'mb-4';
                var title = document.createElement('div');
                title.className = 'fw-bold mb-2';
                title.textContent = group.name;
                var grid  = document.createElement('div');
                grid.className = 'emoji-grid';

                items.forEach(function (it) {
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'emoji-btn';
                    btn.textContent = it[0];
                    btn.title = it[1] || it[0];
                    btn.addEventListener('click', function () { pick(it[0]); });
                    grid.appendChild(btn);
                });

                wrap.appendChild(title);
                wrap.appendChild(grid);
                sectionsEl.appendChild(wrap);
            });

            emptyEl.style.display = shown ? 'none' : '';
        }

        function pick(emoji) {
            copyText(emoji);
            saveRecent(emoji);
            showToast(emoji + ' 복사됨');
            // 목록 위치를 흔들지 않도록 검색 중이 아닐 때만 '최근 사용'을 갱신한다.
            if (!searchEl.value.trim()) { render(); }
        }

        searchEl.addEventListener('input', render);

        render();
    })();
</script>
@endsection
