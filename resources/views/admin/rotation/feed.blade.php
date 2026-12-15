@extends('layouts.app')

@section('title', '후기 피드')

@section('content')
{{-- 이미지 저장: modern-screenshot (상세페이지 디자이너와 같은 라이브러리) · 글꼴: Jua(제목) + Gothic A1(본문) --}}
<script src="https://cdn.jsdelivr.net/npm/modern-screenshot@4.7.0/dist/index.js"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Jua&family=Gothic+A1:wght@400;500;700;800;900&display=swap" rel="stylesheet">

<style>
    /* ── 설정 패널 ── */
    .fd-seg{ display:grid; grid-template-columns:repeat(2, 1fr); gap:.3rem; }
    .fd-seg.is-3{ grid-template-columns:repeat(3, 1fr); }
    .fd-seg input{ position:absolute; opacity:0; pointer-events:none; }
    .fd-seg label{ display:flex; align-items:center; justify-content:center; gap:.3rem; min-height:44px; margin:0; border-radius:10px; border:1px solid #dee2e6; background:#fff; font-weight:800; color:#495057; cursor:pointer; }
    .fd-seg input:checked + label{ color:#fff; border-color:transparent; }
    .fd-seg input:focus-visible + label{ outline:3px solid #74c0fc; }
    .fd-seg input[value="munto"]:checked + label{ background:#f76707; }
    .fd-seg input[value="frip"]:checked + label{ background:#1098ad; }
    .fd-seg.is-theme input:checked + label{ background:#7a1f3d; }
    .fd-swatch{ width:14px; height:14px; border-radius:50%; display:inline-block; box-shadow:0 0 0 1px rgba(0,0,0,.1); }
    .fd-label{ font-size:.8rem; font-weight:800; color:#495057; margin-bottom:.3rem; }
    .fd-photos{ display:grid; grid-template-columns:repeat(4, 1fr); gap:.35rem; }
    .fd-photos button{ position:relative; aspect-ratio:1/1; padding:0; border-radius:10px; border:2px solid transparent; overflow:hidden; background:#f1f3f5; }
    .fd-photos button img{ width:100%; height:100%; object-fit:cover; }
    .fd-photos button.is-on{ border-color:#7a1f3d; box-shadow:0 0 0 2px #fff inset; }
    .fd-photos button.is-none{ display:flex; align-items:center; justify-content:center; font-size:.75rem; font-weight:800; color:#868e96; }
    .fd-checks{ display:flex; flex-wrap:wrap; gap:.4rem .9rem; }
    .fd-checks label{ display:flex; align-items:center; gap:.35rem; min-height:36px; font-weight:700; margin:0; }
    .fd-checks input{ width:18px; height:18px; }

    /* ── 미리보기: 1080×1080 원본을 화면 폭에 맞춰 줄여 보여준다 ── */
    .fd-preview{ position:relative; width:100%; max-width:540px; margin:0 auto; aspect-ratio:1/1; border-radius:14px; overflow:hidden; box-shadow:0 12px 30px -16px rgba(0,0,0,.5); background:#f1f3f5; }
    .fd-preview > #fdCapture{ position:absolute; left:0; top:0; transform-origin:top left; }

    /* ── 피드 이미지 (1080×1080 고정, 이 영역이 그대로 PNG 가 된다) ── */
    #fdCapture{ width:1080px; height:1080px; position:relative; overflow:hidden; font-family:'Gothic A1','Pretendard','Apple SD Gothic Neo',sans-serif; color:#fff; }
    #fdCapture .fd-bg{ position:absolute; inset:0; background-size:cover; background-position:center; }
    #fdCapture .fd-veil{ position:absolute; inset:0; }
    #fdCapture .fd-body{ position:absolute; inset:0; display:flex; flex-direction:column; padding:72px 76px 64px; }
    #fdCapture .fd-top{ display:flex; justify-content:space-between; align-items:center; }
    #fdCapture .fd-logo{ display:flex; align-items:center; gap:14px; padding:12px 24px 12px 14px; border-radius:999px; background:rgba(255,255,255,.95); color:#7a1f3d; font-weight:900; font-size:30px; letter-spacing:1px; }
    #fdCapture .fd-logo img{ width:48px; height:48px; object-fit:contain; }
    #fdCapture .fd-type{ padding:12px 24px; border-radius:999px; border:2px solid rgba(255,255,255,.7); font-weight:800; font-size:28px; }
    #fdCapture .fd-mid{ flex:1; display:flex; flex-direction:column; justify-content:center; }
    #fdCapture .fd-date{ display:inline-block; align-self:flex-start; padding:10px 26px; border-radius:999px; font-weight:900; font-size:32px; }
    /* 캡처 결과가 미리보기와 똑같도록 "자동 줄바꿈"을 쓰지 않는다.
       - 제목은 직접 넣은 줄바꿈(Enter)에서만 줄이 바뀌고(white-space:pre), 길면 줄바꿈 대신 글자를 줄인다(fitText).
       - 나머지 한 줄짜리 글도 줄바꿈 없이(nowrap) 넘치면 글자를 줄인다.
       (자동 줄바꿈은 이미지로 만들 때 글꼴 · 이모지 폭이 조금만 달라도 다른 자리에서 줄이 바뀐다) */
    #fdCapture .fd-headline{ margin-top:26px; font-family:'Jua',sans-serif; font-size:86px; line-height:1.18; letter-spacing:-1px; white-space:pre; }
    #fdCapture .fd-sub{ margin-top:18px; font-size:34px; font-weight:700; opacity:.92; white-space:nowrap; }
    #fdCapture .fd-date, #fdCapture .fd-type, #fdCapture .fd-logo, #fdCapture .fd-place, #fdCapture .fd-cta, #fdCapture .fd-stat small{ white-space:nowrap; }
    #fdCapture .fd-stats{ display:flex; gap:20px; margin-top:44px; }
    #fdCapture .fd-stat{ flex:1; min-width:0; padding:26px 28px; border-radius:28px; }
    #fdCapture .fd-stat small{ display:block; font-size:26px; font-weight:800; opacity:.85; }
    #fdCapture .fd-stat b{ display:block; margin-top:6px; font-family:'Jua',sans-serif; font-weight:400; font-size:64px; line-height:1.05; white-space:nowrap; }
    #fdCapture .fd-stat b em{ font-style:normal; font-size:34px; margin-left:4px; }
    #fdCapture .fd-stat.is-main{ flex:1.25; }
    #fdCapture .fd-headline, #fdCapture .fd-sub{ overflow:hidden; }
    /* 날짜 줄 오른쪽: 남 · 여 인원 (성별 색: 남 더스티 네이비 · 여 로즈 — 참가자 명단 이미지와 같은 색) */
    #fdCapture .fd-date-row{ display:flex; align-items:center; justify-content:space-between; gap:20px; }
    #fdCapture .fd-gender{ display:flex; gap:14px; }
    #fdCapture .fd-g{ display:flex; align-items:center; gap:10px; padding:8px 24px 8px 12px; border-radius:999px; background:#fff; white-space:nowrap; box-shadow:0 8px 22px -12px rgba(0,0,0,.45); }
    #fdCapture .fd-g-ico{ width:60px; height:60px; }
    /* 이미지 안 이모지: 아이폰 이모지 이미지(emoji-datasource-apple)로 그린다. 글꼴 이모지는 PC · 안드로이드에서 모양이 달라진다 */
    #fdCapture img.fd-emoji{ display:inline-block; width:1.1em; height:1.1em; vertical-align:-0.18em; margin-right:.2em; }
    #fdCapture .fd-g-txt{ font-size:28px; font-weight:900; }
    #fdCapture .fd-g b{ font-family:'Jua',sans-serif; font-weight:400; font-size:50px; line-height:1; }
    #fdCapture .fd-g.is-m{ color:#36557f; box-shadow:inset 0 0 0 3px #c5d5ea, 0 8px 22px -12px rgba(0,0,0,.45); }
    #fdCapture .fd-g.is-f{ color:#c2255c; box-shadow:inset 0 0 0 3px #ffd0da, 0 8px 22px -12px rgba(0,0,0,.45); }
    #fdCapture.is-blush .fd-g{ border:2px solid #ffd6de; }
    #fdCapture .fd-foot > *{ min-width:0; overflow:hidden; }
    #fdCapture .fd-foot{ display:flex; justify-content:space-between; align-items:flex-end; gap:24px; margin-top:40px; font-size:30px; font-weight:800; }
    #fdCapture .fd-foot .fd-cta{ padding:16px 28px; border-radius:20px; font-weight:900; }
    #fdCapture .fd-foot .fd-place{ opacity:.85; }

    /* 테마: 와인 / 블러쉬 / 나이트 (사진을 쓰면 사진 위에 테마 색 막을 덮는다) */
    #fdCapture.is-wine  .fd-bg{ background-color:#7a1f3d; background-image:radial-gradient(circle at 85% 15%, rgba(255,255,255,.18) 0, transparent 38%), linear-gradient(135deg,#5c1530,#b4385e); }
    #fdCapture.is-wine  .fd-veil{ background:linear-gradient(180deg, rgba(92,21,48,.35), rgba(92,21,48,.88)); }
    #fdCapture.is-wine  .fd-date{ background:#fff4ef; color:#7a1f3d; }
    #fdCapture.is-wine  .fd-stat{ background:rgba(255,255,255,.14); border:2px solid rgba(255,255,255,.22); }
    #fdCapture.is-wine  .fd-stat.is-main{ background:#fff; color:#7a1f3d; }
    #fdCapture.is-wine  .fd-cta{ background:#fff; color:#7a1f3d; }

    #fdCapture.is-blush { color:#5c1530; }
    #fdCapture.is-blush .fd-bg{ background-color:#fff1f3; background-image:radial-gradient(circle at 12% 88%, #ffd6de 0, transparent 40%), radial-gradient(circle at 90% 10%, #ffe8d6 0, transparent 38%), linear-gradient(160deg,#fff7f8,#ffe3ea); }
    #fdCapture.is-blush .fd-veil{ background:linear-gradient(180deg, rgba(255,241,243,.55), rgba(255,241,243,.93)); }
    #fdCapture.is-blush .fd-logo{ background:#fff; box-shadow:0 6px 20px -10px rgba(122,31,61,.5); }
    #fdCapture.is-blush .fd-type{ border-color:#e8708a; color:#c2255c; }
    #fdCapture.is-blush .fd-date{ background:#7a1f3d; color:#fff; }
    #fdCapture.is-blush .fd-headline{ color:#7a1f3d; }
    #fdCapture.is-blush .fd-stat{ background:#fff; border:2px solid #ffc9d3; color:#7a1f3d; }
    #fdCapture.is-blush .fd-stat.is-main{ background:linear-gradient(135deg,#e8708a,#c2255c); border-color:transparent; color:#fff; }
    #fdCapture.is-blush .fd-cta{ background:#7a1f3d; color:#fff; }

    #fdCapture.is-night .fd-bg{ background-color:#1b1f3b; background-image:radial-gradient(circle at 80% 20%, rgba(232,112,138,.35) 0, transparent 40%), radial-gradient(circle at 15% 85%, rgba(74,111,165,.45) 0, transparent 45%), linear-gradient(160deg,#141833,#2b2f55); }
    #fdCapture.is-night .fd-veil{ background:linear-gradient(180deg, rgba(20,24,51,.35), rgba(20,24,51,.9)); }
    #fdCapture.is-night .fd-date{ background:#e8708a; color:#fff; }
    #fdCapture.is-night .fd-stat{ background:rgba(255,255,255,.08); border:2px solid rgba(255,255,255,.16); }
    #fdCapture.is-night .fd-stat.is-main{ background:#e8708a; border-color:transparent; }
    #fdCapture.is-night .fd-cta{ background:#fff; color:#1b1f3b; }

    /* ── 글 ── */
    .fd-text{ min-height:320px; font-size:15px; line-height:1.6; }
    @media (max-width: 575.98px){
        .fd-text{ font-size:16px; min-height:280px; }
        .fd-actions .btn{ min-height:48px; }
    }
</style>

<div class="row row-cards">
    {{-- ① 행사 · 플랫폼 --}}
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-lg-7">
                        <div class="fd-label">행사</div>
                        <select class="form-select" id="fdEvent" style="min-height:44px;">
                            @foreach ($events as $ev)
                                <option value="{{ $ev->id }}" @selected($ev->id === $selectedId)>{{ $ev->status === \App\Models\EventRound::STATUS_CLOSED ? '' : '[종료 전] ' }}{{ $ev->label }}</option>
                            @endforeach
                        </select>
                        <div class="alert alert-warning py-2 mt-2 mb-0 d-none" id="fdOpenWarn"><i class="ti ti-alert-triangle me-1"></i>아직 종료되지 않은 행사예요. 매칭 숫자가 바뀔 수 있어요.</div>
                    </div>
                    <div class="col-12 col-lg-5">
                        <div class="fd-label">올릴 플랫폼</div>
                        <div class="fd-seg" role="radiogroup" aria-label="플랫폼">
                            @foreach ($platformOptions as $i => $pf)
                                <input type="radio" name="fdPlatform" id="fdPf{{ $pf['id'] }}" value="{{ $pf['id'] }}" @checked($i === 0)>
                                <label for="fdPf{{ $pf['id'] }}">{{ $pf['label'] }}</label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ② 이미지 --}}
    <div class="col-12 col-xl-7">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-photo me-1"></i> 피드 이미지 <span class="text-secondary small ms-1">1080 × 1080</span></h3></div>
            <div class="card-body">
                <div class="fd-preview" id="fdPreview">
                    <div id="fdCapture" class="is-wine">
                        <div class="fd-bg" id="fdBg"></div>
                        <div class="fd-veil" id="fdVeil" style="display:none;"></div>
                        <div class="fd-body">
                            <div class="fd-top">
                                <div class="fd-logo"><img src="{{ asset('images/logo.png') }}" alt="">ROTABLE</div>
                                <div class="fd-type" id="fdType"></div>
                            </div>
                            <div class="fd-mid">
                                <div class="fd-date-row">
                                    <div class="fd-date" id="fdDate"></div>
                                    {{-- 참여 인원 남 · 여. 아이콘은 아이폰 이모지(🙋‍♂️ 🙋‍♀️) 이미지라 어느 기기에서 받아도 같은 모양 --}}
                                    <div class="fd-gender" id="fdGender">
                                        <div class="fd-g is-m">
                                            <img class="fd-g-ico" src="https://cdn.jsdelivr.net/npm/emoji-datasource-apple@15.1.2/img/apple/64/1f64b-200d-2642-fe0f.png" alt="" crossorigin="anonymous">
                                            <span class="fd-g-txt">남</span><b id="fdMale">0</b>
                                        </div>
                                        <div class="fd-g is-f">
                                            <img class="fd-g-ico" src="https://cdn.jsdelivr.net/npm/emoji-datasource-apple@15.1.2/img/apple/64/1f64b-200d-2640-fe0f.png" alt="" crossorigin="anonymous">
                                            <span class="fd-g-txt">여</span><b id="fdFemale">0</b>
                                        </div>
                                    </div>
                                </div>
                                <div class="fd-headline" id="fdHeadline"></div>
                                <div class="fd-sub" id="fdSub"></div>
                                <div class="fd-stats" id="fdStats"></div>
                            </div>
                            <div class="fd-foot">
                                <div class="fd-place"><img class="fd-emoji" src="https://cdn.jsdelivr.net/npm/emoji-datasource-apple@15.1.2/img/apple/64/1f4cd.png" alt="" crossorigin="anonymous">선릉역 근처</div>
                                <div class="fd-cta" id="fdCta"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mt-2">
                    <div class="col-12 col-md-6">
                        <div class="fd-label">색감</div>
                        <div class="fd-seg is-3 is-theme" role="radiogroup" aria-label="색감">
                            <input type="radio" name="fdTheme" id="fdThemeWine" value="wine" checked><label for="fdThemeWine"><span class="fd-swatch" style="background:#7a1f3d"></span>와인</label>
                            <input type="radio" name="fdTheme" id="fdThemeBlush" value="blush"><label for="fdThemeBlush"><span class="fd-swatch" style="background:#ffd6de"></span>블러쉬</label>
                            <input type="radio" name="fdTheme" id="fdThemeNight" value="night"><label for="fdThemeNight"><span class="fd-swatch" style="background:#1b1f3b"></span>나이트</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="fd-label">보여줄 숫자</div>
                        <div class="fd-checks">
                            <label><input type="checkbox" id="fdShowMatch" checked> 매칭 성사</label>
                            <label><input type="checkbox" id="fdShowRate" checked> 매칭률</label>
                            <label><input type="checkbox" id="fdShowPeople" checked> 참여 남 · 여</label>
                            <label id="fdShowAfterWrap"><input type="checkbox" id="fdShowAfter" checked> 애프터</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="fd-label">큰 제목 <span class="text-secondary fw-normal">(줄바꿈 가능)</span></div>
                        <textarea class="form-control" id="fdHeadlineInput" rows="2" maxlength="40"></textarea>
                    </div>
                    <div class="col-12">
                        <div class="fd-label">작은 글</div>
                        <input type="text" class="form-control" id="fdSubInput" maxlength="40" style="min-height:44px;">
                    </div>
                    <div class="col-12">
                        <div class="fd-label">배경 사진 <span class="text-secondary fw-normal">(현장 사진 위에 색을 덮어요)</span></div>
                        <div class="fd-photos" id="fdPhotos"></div>
                    </div>
                    <div class="col-12 fd-actions">
                        <button type="button" class="btn btn-pink w-100" id="fdDownload" style="min-height:46px;"><i class="ti ti-download me-1"></i>이미지 다운로드 (1080×1080 PNG)</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ③ 글 --}}
    <div class="col-12 col-xl-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                <h3 class="card-title mb-0"><i class="ti ti-file-text me-1"></i> 피드 글</h3>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="fdRegen"><i class="ti ti-refresh me-1"></i>다시 만들기</button>
            </div>
            <div class="card-body d-flex flex-column gap-2">
                <div class="small text-secondary">플랫폼 · 숫자에 맞춰 자동으로 만들어요. 직접 고친 뒤에는 자동으로 바뀌지 않고, <b>다시 만들기</b>를 누르면 처음 글로 돌아가요.</div>
                <textarea class="form-control fd-text flex-fill" id="fdText"></textarea>
                <div class="d-flex justify-content-between small text-secondary"><span id="fdTextCount">0자</span><span id="fdTextEdited" class="d-none text-warning fw-bold">직접 고친 글</span></div>
                <button type="button" class="btn btn-primary w-100 fd-actions" id="fdCopy" style="min-height:46px;"><i class="ti ti-copy me-1"></i>글 복사</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function(){
        var DATA_TPL   = @json(route('admin.rotation.feed.data', ['id' => '__ID__']));
        var PHOTOS     = @json($photos);
        var PLATFORMS  = @json(collect($platformOptions)->pluck('label', 'id'));
        var EMOJI_URL  = 'https://cdn.jsdelivr.net/npm/emoji-datasource-apple@15.1.2/img/apple/64/';
        function emojiImg(code){ return '<img class="fd-emoji" src="' + EMOJI_URL + code + '.png" alt="" crossorigin="anonymous">'; }
        // 직접 입력한 제목 · 작은 글의 이모지도 아이폰 이모지 이미지로 바꿔 그린다. (이미지가 없으면 원래 글자로 둔다)
        var EMOJI_RE = /\p{Extended_Pictographic}(?:\uFE0F|\u200D\p{Extended_Pictographic}|[\u{1F3FB}-\u{1F3FF}])*/gu;
        function withAppleEmoji(text){
            return esc(text).replace(EMOJI_RE, function(e){
                var cps = Array.from(e).map(function(c){ return c.codePointAt(0).toString(16); });
                if (cps.indexOf('200d') === -1) { cps = cps.filter(function(c){ return c !== 'fe0f'; }); }
                return '<img class="fd-emoji" src="' + EMOJI_URL + cps.join('-') + '.png" alt="' + e + '" crossorigin="anonymous" onerror="this.replaceWith(document.createTextNode(this.alt))">';
            });
        }
        var FONT_CSS   = 'https://fonts.googleapis.com/css2?family=Jua&family=Gothic+A1:wght@400;500;700;800;900&display=swap';

        var HEADLINES = {
            one:  '한 분 한 분,\n설렘 가득했던 시간 💘',
            wine: '와인 한 잔에\n설렘 가득했던 밤 🍷',
        };
        var THEME_BY_TYPE = { one: 'blush', wine: 'wine' };

        var state = { data: null, photo: '', textEdited: false };

        function esc(v){ return $('<div>').text(v == null ? '' : v).html(); }
        function platform(){ return $('input[name="fdPlatform"]:checked').val(); }
        function platformLabel(){ return PLATFORMS[platform()] || ''; }
        function theme(){ return $('input[name="fdTheme"]:checked').val(); }

        /* ===== 미리보기 크기: 1080 원본을 카드 폭에 맞춰 줄인다 ===== */
        function fitPreview(){
            var box = document.getElementById('fdPreview');
            var cap = document.getElementById('fdCapture');
            cap.style.transform = 'scale(' + (box.clientWidth / 1080) + ')';
        }
        $(window).on('resize', fitPreview);

        /* ===== 넘치는 글은 줄바꿈 대신 글자를 줄인다 (미리보기 = 다운로드 결과) =====
         *  scrollWidth/clientWidth 는 transform(축소) 영향을 받지 않는 원본(1080) 기준 값이다. */
        function fitText(el, maxPx, minPx){
            if (!el) { return; }
            var size = maxPx;
            el.style.fontSize = size + 'px';
            while (size > minPx && el.scrollWidth > el.clientWidth + 1) {
                size -= 2;
                el.style.fontSize = size + 'px';
            }
        }
        function fitAll(){
            fitText(document.getElementById('fdHeadline'), 86, 48);
            fitText(document.getElementById('fdSub'), 34, 22);
            fitText(document.getElementById('fdCta'), 30, 22);
        }

        /* ===== 이미지 ===== */
        function renderImage(){
            var d = state.data;
            if (!d) { return; }
            var $cap = $('#fdCapture');
            $cap.removeClass('is-wine is-blush is-night').addClass('is-' + theme());

            $('#fdBg').css('background-image', state.photo ? 'url("' + state.photo + '")' : '');
            $('#fdVeil').toggle(!!state.photo);

            $('#fdType').text(d.type_label);
            $('#fdDate').text((d.date_label || '') + ' · 로테이블');
            $('#fdHeadline').html(withAppleEmoji($('#fdHeadlineInput').val()));
            $('#fdSub').html(withAppleEmoji($('#fdSubInput').val()));
            $('#fdCta').text('다음 회차도 ' + platformLabel() + '에서 만나요!');

            var cards = [];
            if ($('#fdShowMatch').is(':checked')) {
                cards.push('<div class="fd-stat is-main"><small>' + emojiImg('1f498') + '매칭 성사</small><b>' + d.match_pairs + '<em>쌍</em></b></div>');
            }
            if ($('#fdShowRate').is(':checked')) {
                cards.push('<div class="fd-stat"><small>' + emojiImg('1f4ab') + '매칭률</small><b>' + d.match_rate + '<em>%</em></b></div>');
            }
            if (d.after_pairs !== null && $('#fdShowAfter').is(':checked')) {
                cards.push('<div class="fd-stat"><small>' + emojiImg('2615') + '애프터</small><b>' + d.after_pairs + '<em>쌍</em></b></div>');
            }
            $('#fdStats').html(cards.join('')).toggle(cards.length > 0);
            // 참여 인원은 숫자 카드가 아니라 카드 아래 한 줄로 (카드는 최대 3개라 1:1 에서 넘치지 않게)
            $('#fdMale').text(d.male);
            $('#fdFemale').text(d.female);
            $('#fdGender').toggle($('#fdShowPeople').is(':checked'));
            fitAll();
            fitPreview();
        }

        function renderPhotos(){
            var list = PHOTOS[state.data && state.data.type === 'one' ? 'solo' : 'wine'] || [];
            var html = '<button type="button" class="is-none' + (state.photo ? '' : ' is-on') + '" data-photo="">사진 없음</button>';
            list.forEach(function(u){
                html += '<button type="button" class="' + (state.photo === u ? 'is-on' : '') + '" data-photo="' + esc(u) + '"><img src="' + esc(u) + '" alt="현장 사진"></button>';
            });
            $('#fdPhotos').html(html);
        }

        /* ===== 글 (플랫폼별 말투) ===== */
        function buildText(){
            var d = state.data;
            if (!d) { return ''; }
            var isOne   = d.type === 'one';
            var lines   = [];
            var numbers = [];
            if ($('#fdShowPeople').is(':checked')) { numbers.push('🙋‍♂️ 남 ' + d.male + '명 · 🙋‍♀️ 여 ' + d.female + '명 참여'); }
            if ($('#fdShowMatch').is(':checked')) {
                numbers.push('💘 매칭 성사 ' + d.match_pairs + '쌍' + ($('#fdShowRate').is(':checked') ? ' (매칭률 ' + d.match_rate + '%)' : ''));
            } else if ($('#fdShowRate').is(':checked')) {
                numbers.push('💘 매칭률 ' + d.match_rate + '%');
            }
            if (d.after_pairs !== null && $('#fdShowAfter').is(':checked')) { numbers.push('☕ 애프터 성사 ' + d.after_pairs + '쌍'); }

            // 해시태그: 검색에 잘 걸리도록 운영하는 모든 행사 유형(1:1 · 와인파티 · 온라인)을 행사와 상관없이 함께 넣는다.
            //  이번 행사 유형 태그를 앞에 두고, 나머지 유형 → 지역 → 대상 → 분위기 순. (플랫폼 태그는 아래에서 맨 앞에 붙인다)
            var typeTags = {
                one:    ['#1대1소개팅', '#일대일소개팅', '#로테이션미팅', '#스피드데이팅', '#미팅'],
                wine:   ['#와인파티', '#와인모임', '#와인소개팅', '#와인미팅', '#와인'],
                online: ['#온라인소개팅', '#온라인미팅', '#온라인모임', '#비대면소개팅', '#온라인'],
            };
            var ownType = isOne ? 'one' : 'wine';
            var tags = ['#로테이블', '#로테이션소개팅', '#소개팅', '#소개팅파티', '#단체소개팅']
                .concat(typeTags[ownType])
                .concat(Object.keys(typeTags).filter(function(k){ return k !== ownType; }).reduce(function(acc, k){ return acc.concat(typeTags[k]); }, []))
                .concat(['#선릉', '#선릉역', '#강남', '#역삼', '#선릉소개팅', '#강남소개팅', '#선릉와인파티', '#서울소개팅'])
                .concat(['#직장인소개팅', '#직장인모임', '#2030모임', '#20대', '#30대'])
                .concat(['#자만추', '#인연', '#설렘', '#연애', '#솔로탈출', '#주말모임']);

            if (platform() === 'frip') {
                tags = ['#프립', '#프립모임', '#프립소셜링'].concat(tags);
                lines.push('✨ ' + d.date_label + ' 로테이블 ' + d.type_label + ' 후기');
                lines.push('');
                lines.push(isOne
                    ? '한 분씩 마주 앉아 모든 이성과 1:1로 대화하고, 마음에 든 분을 비밀로 선택했어요.'
                    : '와인 한 잔과 함께 테이블을 옮겨 가며 오늘 오신 모든 분과 이야기 나눴어요.');
                lines.push('');
                lines.push('[이번 회차 결과]');
                numbers.forEach(function(n){ lines.push(n); });
                lines.push('');
                lines.push('참여해 주신 모든 분께 감사드려요 🙏');
                lines.push('다음 일정은 프립에서 확인하고 신청해 주세요 😊');
                lines.push('📍 선릉역 근처');
            } else {
                tags = ['#문토', '#문토모임', '#문토소셜링'].concat(tags);
                lines.push('[' + d.date_label + ' ' + d.type_label + ' 후기 💌]');
                lines.push('이번 회차도 설렘 가득했어요!');
                lines.push('');
                numbers.forEach(function(n){ lines.push(n); });
                lines.push('');
                lines.push(isOne
                    ? '처음엔 어색해도 몇 번 자리를 옮기다 보면 금세 웃음이 터져요 😊'
                    : '와인 한 잔이면 처음 보는 사이도 금방 친해져요 🍷');
                lines.push('와주신 분들 모두 감사드려요 🙏');
                lines.push('다음 회차도 문토에서 만나요!');
            }
            lines.push('');
            lines.push(tags.filter(function(t, i){ return tags.indexOf(t) === i; }).join(' '));
            return lines.join('\n');
        }

        function renderText(force){
            if (state.textEdited && !force) { return; }
            $('#fdText').val(buildText());
            state.textEdited = false;
            updateTextMeta();
        }
        function updateTextMeta(){
            $('#fdTextCount').text($('#fdText').val().length.toLocaleString('ko-KR') + '자');
            $('#fdTextEdited').toggleClass('d-none', !state.textEdited);
        }

        /* ===== 불러오기 ===== */
        function load(){
            var id = $('#fdEvent').val();
            if (!id) { return; }
            history.replaceState(null, '', window.location.pathname + '?eventId=' + encodeURIComponent(id));
            $.getJSON(DATA_TPL.replace('__ID__', id)).done(function(d){
                state.data  = d;
                state.photo = '';
                $('#fdOpenWarn').toggleClass('d-none', d.closed);
                $('#fdShowAfterWrap').toggle(d.after_pairs !== null);
                // 매칭이 0쌍이면 매칭 숫자는 기본으로 숨긴다. (보여주고 싶으면 다시 켜면 된다)
                $('#fdShowMatch').prop('checked', d.match_pairs > 0);
                $('#fdShowRate').prop('checked', d.match_rate > 0);
                $('#fdShowAfter').prop('checked', (d.after_pairs || 0) > 0);
                $('input[name="fdTheme"][value="' + (THEME_BY_TYPE[d.type] || 'wine') + '"]').prop('checked', true);
                $('#fdHeadlineInput').val(HEADLINES[d.type] || HEADLINES.wine);
                $('#fdSubInput').val(d.title);
                renderPhotos();
                renderImage();
                renderText(true);
            }).fail(function(){ salert({ text: '행사 정보를 불러오지 못했어요.', cancel: false }); });
        }

        $('#fdEvent').on('change', load);
        $('input[name="fdPlatform"]').on('change', function(){ renderImage(); renderText(); });
        $('input[name="fdTheme"]').on('change', renderImage);
        $('#fdShowMatch, #fdShowRate, #fdShowPeople, #fdShowAfter').on('change', function(){ renderImage(); renderText(); });
        $('#fdHeadlineInput, #fdSubInput').on('input', renderImage);
        $(document).on('click', '#fdPhotos button', function(){
            state.photo = $(this).data('photo') || '';
            renderPhotos();
            renderImage();
        });
        $('#fdText').on('input', function(){ state.textEdited = true; updateTextMeta(); });
        $('#fdRegen').on('click', function(){ renderText(true); });

        $('#fdCopy').on('click', function(){
            var text = $('#fdText').val();
            function done(){ salert({ text: '피드 글을 복사했어요.', cancel: false }); }
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done, function(){ $('#fdText')[0].select(); document.execCommand('copy'); done(); });
            } else {
                $('#fdText')[0].select();
                document.execCommand('copy');
                done();
            }
        });

        /* ===== 이미지 저장 (1080×1080 PNG) =====
         *  글꼴은 "쓰인 글자만" 담은 작은 폰트 파일을 data URL 로 넣어 Safari 에서도 미리보기와 같게 그린다. (상세페이지 다운로드와 같은 방식) */
        async function blobToDataUrl(blob){
            return new Promise(function(resolve, reject){
                var r = new FileReader();
                r.onload  = function(){ resolve(r.result); };
                r.onerror = reject;
                r.readAsDataURL(blob);
            });
        }
        async function buildFontCss(text){
            var chars = Array.from(new Set(Array.from(String(text || '').replace(/\s+/g, '') + '0123456789·%'))).join('');
            if (!chars || chars.length > 900) { return ''; }
            try {
                var res = await fetch(FONT_CSS + '&text=' + encodeURIComponent(chars), { mode: 'cors' });
                if (!res.ok) { return ''; }
                var css  = await res.text();
                var urls = Array.from(new Set((css.match(/url\((https:[^)]+)\)/g) || []).map(function(u){ return u.slice(4, -1).replace(/^['"]|['"]$/g, ''); })));
                for (var i = 0; i < urls.length; i++) {
                    var f = await fetch(urls[i], { mode: 'cors' });
                    css = css.split(urls[i]).join(await blobToDataUrl(await f.blob()));
                }
                return css;
            } catch (e) {
                return '';
            }
        }

        /* ===== 저장: PC · 안드로이드는 바로 다운로드, iPhone/iPad 는 사진첩 저장 =====
         *  웹은 사진 앱에 직접 쓸 수 없어 공유 시트(Web Share)의 "이미지 저장"을 쓴다. (상세페이지 · 체크인 명단 이미지와 같은 방식)
         *  공유는 "사용자 탭 직후"에만 열리므로, 이미지를 다 만든 뒤 [사진첩에 저장] 버튼을 띄우고 그 탭에서 share 를 부른다. */
        function isIOSDevice(){
            var ua = navigator.userAgent || '';
            return /iPad|iPhone|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
        }
        function canShareImageFiles(){
            if (!isIOSDevice() || !navigator.share || !navigator.canShare) { return false; }
            try {
                return navigator.canShare({ files: [new File([new Blob(['a'])], 'a.png', { type: 'image/png' })] });
            } catch (e) {
                return false;
            }
        }
        function anchorDownload(blob, filename){
            var url  = URL.createObjectURL(blob);
            var link = document.createElement('a');
            link.download = filename;
            link.href     = url;
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(function(){ URL.revokeObjectURL(url); }, 10000);
        }
        function showShareSaveDialog(file){
            $('#fdShareDialog').remove();
            var $box = $(
                '<div id="fdShareDialog" style="position:fixed; inset:0; z-index:3000; background:rgba(17,24,39,.55); display:flex; align-items:center; justify-content:center; padding:16px;">'
                + '<div style="background:#fff; border-radius:14px; padding:26px 28px; text-align:center; max-width:340px; width:100%; box-shadow:0 10px 30px rgba(0,0,0,.25);">'
                +   '<div style="font-size:2.2rem; line-height:1;">✅</div>'
                +   '<div style="margin-top:12px; font-size:16px; font-weight:700; color:#374151;">피드 이미지가 준비됐어요</div>'
                +   '<div style="margin-top:4px; font-size:13px; color:#9ca3af;">아래 버튼을 누른 뒤 “이미지 저장”을 선택하면<br>사진첩에 저장돼요</div>'
                +   '<button type="button" class="fd-share-save" style="margin-top:18px; width:100%; min-height:48px; border:0; border-radius:10px; background:#e83e8c; color:#fff; font-size:15px; font-weight:700;">사진첩에 저장</button>'
                +   '<button type="button" class="fd-share-close" style="margin-top:8px; width:100%; min-height:44px; border:0; background:transparent; color:#6b7280; font-size:13px;">닫기</button>'
                + '</div></div>'
            ).appendTo('body');
            $box.find('.fd-share-close').on('click', function(){ $box.remove(); });
            $box.find('.fd-share-save').on('click', async function(){
                try {
                    await navigator.share({ files: [file] });
                    $box.remove();
                } catch (e) {
                    if (e && e.name === 'AbortError') { return; } // 사용자가 취소 — 다시 누를 수 있게 둔다
                    anchorDownload(file, file.name);              // 공유 불가 → 일반 다운로드로 대체
                    $box.remove();
                }
            });
        }

        $('#fdDownload').on('click', async function(){
            if (typeof modernScreenshot === 'undefined') {
                salert({ text: '이미지 모듈을 불러오지 못했어요. 새로고침해 주세요.', cancel: false });
                return;
            }
            var $btn = $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>만드는 중…');
            var cap  = document.getElementById('fdCapture');
            var prev = cap.style.transform;
            cap.style.transform = 'none';
            try {
                if (document.fonts && document.fonts.ready) { try { await document.fonts.ready; } catch (e) {} }
                fitAll();
                var css  = await buildFontCss(cap.textContent);
                var opts = { width: 1080, height: 1080, scale: 1, type: 'image/png', fetch: { requestInit: { mode: 'cors', cache: 'no-cache' } } };
                if (css) { opts.font = { cssText: css }; }
                var blob = await modernScreenshot.domToBlob(cap, opts);
                var d    = state.data || {};
                var name = '로테이블_후기피드_' + (d.date || '') + '_' + platformLabel() + '.png';
                if (canShareImageFiles()) {
                    showShareSaveDialog(new File([blob], name, { type: 'image/png' }));
                } else {
                    anchorDownload(blob, name);
                }
            } catch (e) {
                salert({ text: '이미지를 만들지 못했어요. 다시 시도해 주세요.', cancel: false });
            } finally {
                cap.style.transform = prev;
                fitPreview();
                $btn.prop('disabled', false).html('<i class="ti ti-download me-1"></i>이미지 다운로드 (1080×1080 PNG)');
            }
        });

        fitPreview();
        if (document.fonts && document.fonts.ready) { document.fonts.ready.then(fitAll); } // 글꼴이 늦게 오면 폭이 바뀌므로 다시 맞춘다
        if ($('#fdEvent option').length) { load(); }
    });
</script>
@endsection
