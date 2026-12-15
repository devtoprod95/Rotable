@extends('layouts.app')

@section('title', '초대 멘트')

@php
    // 셀렉트/멘트 자동 채움용 행사 데이터(JS 로 전달).
    $weekdaysKo = ['일', '월', '화', '수', '목', '금', '토'];
    $eventsJson = $events->map(function ($e) use ($weekdaysKo) {
        $time = '';
        if ($e->event_time) {
            $dt   = $e->event_time;
            $dow  = $weekdaysKo[(int) $dt->dayOfWeek] ?? '';
            // 오전/오후 12시간제 표기 (예: 오후 12시 00분 / 오전 9시 30분)
            $hour24 = (int) $dt->format('G');
            $ampm   = $hour24 < 12 ? '오전' : '오후';
            $hour12 = $hour24 % 12;
            if ($hour12 === 0) { $hour12 = 12; }
            $min    = $dt->format('i');
            $timeKo = $ampm . ' ' . $hour12 . '시' . ($min !== '00' ? ' ' . (int) $min . '분' : '');
            $time   = $dt->format('n월 j일') . ' ' . $dow . '요일 ' . $timeKo;
        }
        return [
            'id'    => $e->id,
            'title' => $e->title,
            'type'  => $e->type, // wine | one
            'time'  => $time,    // 예: 11월 11일 화요일 오후 12시
            'date'  => $e->event_time ? $e->event_time->format('n/j') . '(' . ($weekdaysKo[(int) $e->event_time->dayOfWeek] ?? '') . ')' : '', // 예: 11/15(일)
        ];
    })->values();
@endphp

@section('content')
{{--
    초대 멘트 생성기 (홍보).
    - 종료가 아닌 행사를 셀렉트로 고르면, 유형/행사명/일시가 멘트에 자동 반영된다.
    - 성별(남/여) × 혜택(없음 / 80% 페이백 / 무료 참여)으로 멘트가 달라지고, 무료면 본문에 바로 명시된다.
    - 신청은 별도 링크 없이 "프로필을 눌러 신청"하도록 안내한다.
    - 플랫폼(문토/네이버)에 따라 문구가 달라진다. 네이버는 블로거 게시글에 남기는 짧은 댓글(오픈채팅 문의 유도).
    - 문구는 화면에서 자유롭게 고친 뒤 [복사] 한다. (저장되지 않음)
--}}
<div class="row row-cards mt-2">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                @if ($events->isEmpty())
                    <div class="text-center text-muted py-5">
                        초대할 수 있는 행사가 없어요. (종료되지 않은 행사가 필요합니다)<br>
                        먼저 <b>행사 목록</b>에서 행사를 생성해 주세요.
                    </div>
                @else
                <div class="btn-group w-100 mb-3" role="group" id="inv-platform" aria-label="플랫폼 선택">
                    <button type="button" class="btn btn-lg btn-primary active" data-val="munto"><i class="ti ti-message-circle me-1"></i>문토 멘트</button>
                    <button type="button" class="btn btn-lg btn-outline-primary" data-val="naver"><i class="ti ti-brand-blogger me-1"></i>네이버 블로그 댓글</button>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-5">
                        <label class="form-label mb-1">행사 선택</label>
                        <select class="form-select" id="inv-event">
                            @foreach ($events as $e)
                                <option value="{{ $e->id }}">
                                    [{{ $typeOptions[$e->type] ?? $e->type }}] {{ $e->title }}
                                    @if ($e->event_time) ({{ $e->event_time->format('n/j H:i') }}) @endif
                                </option>
                            @endforeach
                        </select>
                        <small class="form-hint text-muted">유형·일시는 자동 반영되고, 아래 내용은 자유롭게 수정할 수 있어요.</small>
                    </div>
                    <div class="col-12 col-md-auto">
                        <label class="form-label mb-1">성별</label>
                        <div class="btn-group d-flex" role="group" id="inv-gender">
                            <button type="button" class="btn btn-outline-blue" data-val="M">👨 남성</button>
                            <button type="button" class="btn btn-outline-pink active" data-val="F">👩 여성</button>
                        </div>
                    </div>
                    <div class="col-12 col-md-auto">
                        <label class="form-label mb-1">혜택</label>
                        <div class="btn-group d-flex" role="group" id="inv-free">
                            <button type="button" class="btn btn-outline-secondary" data-val="0">혜택 없음</button>
                            <button type="button" class="btn btn-outline-green active" data-val="payback">80% 페이백</button>
                            <button type="button" class="btn btn-outline-orange" data-val="free">무료 참여</button>
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-pink-lt" id="inv-summary"></span>
                    <button type="button" class="btn btn-primary btn-sm ms-auto" id="inv-copy">
                        <i class="ti ti-copy me-1"></i> 복사
                    </button>
                </div>

                <textarea id="inv-text" class="form-control" rows="20"
                          style="line-height:1.75; font-size:.95rem;"></textarea>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function () {
        var EVENTS = @json($eventsJson);
        if (!EVENTS.length) { return; }

        // 행사 타입 코드 정규화: 'wine' | 'one'/'solo' → 'wine' | 'solo'
        function normType(t) { return (t === 'wine') ? 'wine' : 'solo'; }

        // ─────────────────────────────────────────────────────────────
        // 멘트 풀: build(ctx) 가 초대 멘트 전문을 만든다.
        //  ctx = { title, time, type, gender('M'|'F'), benefit('0'|'payback'|'free') }
        //  톤: 운영자가 직접 보내는 담백한 권유체 + 핵심 혜택 나열 + 가벼운 마감 유도.
        // ─────────────────────────────────────────────────────────────

        // 첫 인사 + 초대 한 줄. 혜택(80% 페이백 / 무료)이 있으면 첫 줄에서 바로 밝힌다.
        function greetingLines(ctx) {
            var title = "'" + (ctx.title || '{행사명}') + "'";
            var invite = ctx.benefit === 'payback'
                ? title + '에 참가비 80% 페이백(환급) 조건으로 모시고 싶어 연락드려요.'
                : ctx.benefit === 'free'
                    ? title + '에 참가비 무료로 모시고 싶어 연락드려요.'
                    : title + '에 초대드리고 싶어 연락드려요.';
            return ['안녕하세요 😊 로테이블입니다.', invite];
        }

        // 유형별 소개: 어떤 자리인지 → 매칭 방식 → 편한 점 → 성별 한 줄. 한 줄에 한 가지만.
        function bodyLines(type, gender) {
            if (type === 'wine') {
                return [
                    '🍷 와인·핑거푸드 무제한, 테이블을 돌며 여러 분과 자연스럽게 대화하는 로테이션 소개팅이에요.',
                    '💘 마음에 든 분은 비밀 투표로 선택하고, 서로 선택하면 연락처가 공개돼요.',
                    '📱 모든 진행은 스마트폰으로 간편하게, 2차 비용도 무료예요.',
                    gender === 'F' ? '🙌 혼자 오셔도 어색할 틈 없이 편하게 어울릴 수 있어요.' : '🙌 혼자 오셔도 어색할 틈 없이 자연스럽게 어울릴 수 있어요.'
                ];
            }
            var lines = [
                '☕ 한 분씩 마주 앉아 1:1로 대화하는 로테이션 소개팅이에요. (다과·음료 제공)',
                '💘 대화가 끝나면 비밀 투표로 선택하고, 서로 선택했을 때만 연락처가 공개돼요.',
                '📱 스마트폰으로 간편하게, 거절 걱정 없이 편하게 참여하실 수 있어요.'
            ];
            if (gender !== 'F') { lines.push('🙌 한 분 한 분 제대로 대화할 수 있어 단체보다 집중이 잘 돼요.'); }
            return lines;
        }

        // 혜택(80% 페이백·무료)의 참여 조건: 문토 별점 5점 + 짧은 후기. 눈에 띄게 따로 묶는다.
        // 페이백은 입금할 계좌가 필요하므로 신청 후 은행·계좌번호·성함을 남겨 달라고 안내한다.
        function conditionLines(ctx) {
            if (ctx.benefit !== 'payback' && ctx.benefit !== 'free') { return []; }
            var lines = [
                '⭐ 참여 조건 (꼭 확인해 주세요!)',
                '👉 행사 후 문토에 【별점 5점 ⭐⭐⭐⭐⭐ + 짧은 후기】 남기기'
            ];
            if (ctx.benefit === 'payback') {
                lines.push('후기 확인 후 그날 바로 참가비의 80%를 입금해 드려요.');
                lines.push('💳 신청 후 페이백 받으실 【은행 · 계좌번호 · 성함】을 남겨 주세요.');
            } else {
                lines.push('이 조건으로 참가비 없이 무료로 모셔요.');
            }
            return lines;
        }

        // 마무리: 마감 안내 + 다른 일정 안내.
        function closingLines() {
            return [
                '자리는 조기 마감될 수 있어요 💘',
                '다른 날짜·시간대 행사도 열려 있으니, 제 프로필에서 편한 일정으로 골라 주세요 👀'
            ];
        }

        // ─────────────────────────────────────────────────────────────
        // 네이버: 블로거 게시글에 남기는 "댓글"용 멘트.
        //  긴 모집글이 아니라 짧고 광고 티가 덜 나게: 인사 → 한 줄 소개 → 핵심 정보(일시/장소/혜택) → 소개 페이지 링크.
        // ─────────────────────────────────────────────────────────────
        var OPEN_CHAT_URL = 'https://open.kakao.com/o/gdLw3DWi';
        var PROMO_URL = '{{ route('public.offline') }}';   // 공개 소개 페이지 (일정 · 라인업 · 사용법)

        function buildNaver(ctx) {
            var type    = normType(ctx.type);
            var isF     = ctx.gender === 'F';
            var recruit = isF ? '여성' : '남성';
            var free    = ctx.benefit === 'free';
            var typeName = (type === 'wine') ? '와인파티' : '1:1 로테이션 소개팅';
            var typeDesc = (type === 'wine')
                ? '와인·핑거푸드와 함께 테이블을 옮겨 다니며 여러 분과 대화해요.'
                : '한 분씩 마주 앉아 1:1로 대화해요.';
            var line  = '━━━━━━━━━━━━━━';

            var lines = [
                '안녕하세요 😊 로테이블입니다.',
                '좋은 글 잘 보고 갑니다!',
                '',
                '선릉역에서 ' + typeName + (type === 'wine' ? '를' : '을') + ' 운영하고 있어요.',
                typeDesc,
                '서로 선택했을 때만 연락처가 공개돼서 부담 없어요 💘',
                ''
            ];
            lines.push(free
                ? '🎁 이번에 ' + recruit + ' 참가자를 선착순 무료로 모시고 있어요'
                : '👥 이번에 ' + recruit + ' 참가자를 모집하고 있어요');
            lines.push(
                '',
                line,
                '📅 1단계. 일정 확인',
                '👉 ' + PROMO_URL,
                '   열려 있는 일정과 ' + (isF ? '남성분들' : '여성분들') + '의 라인업(직업·나이·키)을 볼 수 있어요.',
                '',
                '💬 2단계. 카톡으로 원하는 일정 알려주기',
                '👉 ' + OPEN_CHAT_URL,
                '   마음에 드는 일정을 오픈카톡으로 말씀해 주세요!',
                line
            );
            if (free) {
                lines.push(
                    '',
                    '✍️ 무료 참여 조건 (꼭 확인해 주세요!)',
                    '',
                    '1️⃣ 오픈카톡에 【원하는 일정 + 내 블로그 주소】 남기기',
                    '',
                    '2️⃣ 【보증금 2만원】 입금 후 【반환받을 은행 · 계좌번호 · 성함】 전달하기',
                    '',
                    '3️⃣ 행사 참여 후 【블로그 후기】 작성하면 보증금 바로 반환 💸',
                    '',
                    '🚫 아래의 경우 보증금은 돌려드리지 않아요',
                    '· 노쇼 (연락 없이 불참)',
                    '· 15분 이상 지각',
                    '· 중도 퇴실',
                    '· 행사 후 블로그 후기 미작성',
                    '',
                    '📝 후기는 좋게만 쓰지 않으셔도 돼요.',
                    '    느낀 대로, 쓰고 싶은 대로 솔직한 실제 후기면 충분해요!'
                );
            }
            lines.push('', '궁금한 점은 오픈카톡으로 편하게 물어봐 주세요 😊');
            return lines.join("\n");
        }

        function build(ctx) {
            if (ctx.platform === 'naver') { return buildNaver(ctx); }
            var type  = normType(ctx.type);
            var line  = '━━━━━━━━━━━━━━';
            var info  = ['🗓 일시: ' + (ctx.time || '{일시}'), '📍 장소: 선릉역 근처'];
            if (ctx.benefit === 'payback') { info.push('🎁 혜택: 참가비 80% 페이백'); }
            if (ctx.benefit === 'free') { info.push('🎁 혜택: 참가비 무료 (선착순)'); }

            var cond  = conditionLines(ctx);
            var lines = []
                .concat(greetingLines(ctx), [''])
                .concat(bodyLines(type, ctx.gender), [''])
                .concat([line], info, [line], [''])
                .concat(cond.length ? cond.concat(['']) : [])
                .concat(closingLines());
            return lines.join("\n");
        }

        var GENDER_LABEL = { M: '남성', F: '여성' };
        var state = { platform: 'munto', gender: 'F', benefit: 'payback' };

        function currentEvent() {
            var id = String($('#inv-event').val());
            return EVENTS.find(function (e) { return String(e.id) === id; }) || EVENTS[0];
        }

        // 혜택 라벨. 네이버 댓글은 페이백이 없고 무료 참여만 쓴다.
        var BENEFIT_LABEL = { '0': '혜택 없음', payback: '80% 페이백', free: '무료 참여' };

        // 혜택 버튼 상태 동기화: 네이버면 80% 페이백 버튼을 숨기고(선택돼 있었다면 무료 참여로 대체)
        function syncBenefitButtons() {
            var naver = state.platform === 'naver';
            if (naver && state.benefit === 'payback') { state.benefit = 'free'; }
            $('#inv-free button[data-val="payback"]').toggleClass('d-none', naver);
            $('#inv-free button').removeClass('active');
            $('#inv-free button[data-val="' + state.benefit + '"]').addClass('active');
        }

        // 선택 상태(플랫폼 · 성별 · 혜택 · 행사)는 쿼리파라미터로 유지해 새로고침 · 뒤로가기에도 보존한다.
        var QUERY_KEYS = { platform: 'platform', gender: 'gender', benefit: 'benefit' };
        function saveQuery() {
            var q = new URLSearchParams(window.location.search);
            Object.keys(QUERY_KEYS).forEach(function (k) { q.set(QUERY_KEYS[k], state[k]); });
            q.set('event', String($('#inv-event').val()));
            history.replaceState(null, '', window.location.pathname + '?' + q.toString());
        }
        function restoreQuery() {
            var q = new URLSearchParams(window.location.search);
            var allowed = { platform: ['munto', 'naver'], gender: ['M', 'F'], benefit: ['0', 'payback', 'free'] };
            Object.keys(allowed).forEach(function (k) {
                var v = q.get(QUERY_KEYS[k]);
                if (v !== null && allowed[k].indexOf(v) !== -1) { state[k] = v; }
            });
            var ev = q.get('event');
            if (ev !== null && EVENTS.some(function (e) { return String(e.id) === ev; })) { $('#inv-event').val(ev); }
            $('#inv-platform button').each(function () {
                var on = String($(this).data('val')) === state.platform;
                $(this).toggleClass('active', on).toggleClass('btn-primary', on).toggleClass('btn-outline-primary', !on);
            });
            $('#inv-gender button').each(function () { $(this).toggleClass('active', String($(this).data('val')) === state.gender); });
        }

        function render() {
            syncBenefitButtons();
            var ev = currentEvent();
            var ctx = {
                title: ev.title,
                time: ev.time,
                date: ev.date,
                platform: state.platform,
                type: ev.type,
                gender: state.gender,
                benefit: state.benefit
            };
            $('#inv-text').val(build(ctx));
            saveQuery();
            var typeLabel = normType(ev.type) === 'wine' ? '와인파티' : '1:1 소개팅';
            $('#inv-summary').text(
                (state.platform === 'naver' ? '네이버' : '문토') + ' · ' + typeLabel + ' · ' + GENDER_LABEL[state.gender]
                + ' · ' + BENEFIT_LABEL[state.benefit]
            );
        }

        function bindGroup(sel, key) {
            $(sel).on('click', 'button', function () {
                $(sel + ' button').removeClass('active');
                $(this).addClass('active');
                state[key] = String($(this).data('val'));
                render();
            });
        }
        bindGroup('#inv-platform', 'platform');
        // 선택된 플랫폼은 꽉 찬 색, 아닌 쪽은 테두리만
        $('#inv-platform').on('click', 'button', function () {
            $('#inv-platform button').removeClass('btn-primary').addClass('btn-outline-primary');
            $(this).removeClass('btn-outline-primary').addClass('btn-primary');
        });
        bindGroup('#inv-gender', 'gender');
        bindGroup('#inv-free', 'benefit');
        $('#inv-event').on('change', render);

        $('#inv-copy').on('click', async function () {
            var ta = document.getElementById('inv-text');
            try {
                await navigator.clipboard.writeText(ta.value);
            } catch (e) {
                ta.select();
                document.execCommand('copy');
            }
            var original = $(this).html();
            $(this).html('<i class="ti ti-check me-1"></i> 복사됨');
            var btn = this;
            setTimeout(function () { $(btn).html(original); }, 1500);
        });

        restoreQuery();
        render();
    });
</script>
@endsection
