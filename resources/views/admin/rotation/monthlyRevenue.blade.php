@extends('layouts.app')

@section('title', '손익 현황')

@section('content')
{{-- 월 선택 달력: flatpickr(레이아웃에서 이미 로드) 의 공식 monthSelect 플러그인 --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/monthSelect/style.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/monthSelect/index.js"></script>
{{-- 월별 차트: ApexCharts (Tabler 가 공식으로 쓰는 차트 라이브러리. 이 화면에서만 불러온다) --}}
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>

<style>
    /* ── 조회 기간 ── */
    .mr-toolbar{ display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.6rem; }
    .mr-mode{ display:grid; grid-template-columns:repeat(3, 1fr); gap:.25rem; padding:.25rem; border-radius:12px; background:#f1f3f5; }
    .mr-mode button{ min-height:40px; min-width:64px; padding:0 .9rem; border-radius:9px; border:0; background:transparent; color:#495057; font-weight:800; }
    .mr-mode button.is-on{ background:#fff; color:#206bc4; box-shadow:0 1px 3px rgba(0,0,0,.12); }
    .mr-pick{ display:flex; align-items:center; gap:.3rem; }
    .mr-pick .btn{ min-height:42px; min-width:42px; padding:0; }
    .mr-pick input, .mr-pick select{ min-height:42px; min-width:170px; text-align:center; font-weight:800; cursor:pointer; background:#fff; }
    @media (max-width: 575.98px){
        .mr-toolbar{ flex-direction:column; align-items:stretch; }
        .mr-pick{ width:100%; }
        .mr-pick input, .mr-pick select{ flex:1 1 auto; min-width:0; }
    }

    /* ── 최종 순이익 (히어로) ── */
    .mr-hero{ border-radius:16px; padding:1.1rem 1.2rem; background:linear-gradient(135deg,#2b8a3e,#37b24d); color:#fff; }
    .mr-hero.is-loss{ background:linear-gradient(135deg,#c92a2a,#f03e3e); }
    .mr-hero-label{ font-size:.9rem; font-weight:700; opacity:.9; }
    .mr-hero-num{ font-size:clamp(1.8rem, 8vw, 2.6rem); font-weight:900; line-height:1.15; letter-spacing:-.5px; overflow-wrap:anywhere; }
    .mr-hero-sub{ display:flex; flex-wrap:wrap; gap:.35rem .9rem; margin-top:.35rem; font-size:.85rem; font-weight:700; opacity:.95; }
    /* 투자 → 매출 → 최종 순이익: 3칸 고정 격자. 칸 사이 화살표는 ::after 로 그려 줄바꿈되지 않게 한다 */
    .mr-roi{ display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:1.1rem; margin-top:.85rem; padding:.7rem .8rem; border-radius:12px; background:rgba(255,255,255,.16); }
    .mr-roi-step{ position:relative; min-width:0; }
    .mr-roi-step:not(:last-child)::after{ content:'→'; position:absolute; right:-.85rem; top:50%; transform:translateY(-50%); font-weight:900; opacity:.75; }
    .mr-roi small{ display:block; font-size:.72rem; font-weight:700; opacity:.85; }
    .mr-roi b{ display:block; font-size:clamp(.88rem, 3.4vw, 1.08rem); font-weight:900; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-variant-numeric:tabular-nums; }
    .mr-roi-rate{ display:flex; justify-content:flex-end; align-items:center; gap:.4rem; margin-top:.5rem; font-size:.8rem; font-weight:700; opacity:.95; }
    .mr-roi-rate b{ padding:.1rem .6rem; border-radius:999px; background:#fff; color:#2b8a3e; font-size:1rem; font-weight:900; }
    .mr-hero.is-loss .mr-roi-rate b{ color:#c92a2a; }

    /* 투자 내역: 히어로 아래 별도 앰버 박스 (항목 왼쪽 · 금액 오른쪽) */
    .mr-invest{ margin:.6rem 0 0; padding:.6rem .8rem; border-radius:12px; background:#fff9db; border:1px solid #ffec99; color:#5c3c00; font-size:.85rem; }
    .mr-invest-title{ font-size:.78rem; font-weight:800; color:#e67700; margin-bottom:.2rem; }
    .mr-invest dl > div{ display:flex; justify-content:space-between; align-items:baseline; gap:.5rem; padding:.15rem 0; }
    .mr-invest dt{ font-weight:700; margin:0; }
    .mr-invest dt small{ font-weight:600; color:#a67c00; }
    .mr-invest dd{ margin:0; font-weight:800; white-space:nowrap; font-variant-numeric:tabular-nums; }
    .mr-invest .is-total{ margin-top:.25rem; padding-top:.35rem; border-top:1px dashed #ffd43b; }
    .mr-invest .is-total dt, .mr-invest .is-total dd{ color:#e67700; font-weight:900; }
    .mr-notice{ margin-top:.6rem; padding:.55rem .75rem; border-radius:10px; font-size:.85rem; word-break:keep-all; }
    .mr-notice.is-info{ background:#e7f5ff; color:#1864ab; }
    .mr-notice.is-warn{ background:#fff4e6; color:#a6420c; }

    /* ── 계산 흐름 (매출 → 최종) ── */
    .mr-flow{ margin:0; padding:0; list-style:none; }
    .mr-flow li{ display:flex; justify-content:space-between; align-items:center; gap:.5rem; padding:.55rem .25rem; border-bottom:1px dashed #e9ecef; font-weight:700; }
    .mr-flow li:last-child{ border-bottom:0; }
    .mr-flow li span{ color:#495057; }
    .mr-flow li small{ display:block; font-size:.74rem; font-weight:600; color:#868e96; }
    .mr-flow li b{ font-size:1.02rem; white-space:nowrap; font-variant-numeric:tabular-nums; }
    .mr-flow li.is-minus b{ color:#d63939; }
    .mr-flow li.is-sub{ background:#f8f9fa; border-radius:10px; border-bottom:0; margin:.25rem 0; padding:.6rem .6rem; }
    .mr-flow li.is-sub b{ color:#087f5b; }
    .mr-flow li.is-final{ background:#ebfbee; border-radius:10px; border-bottom:0; margin-top:.25rem; padding:.7rem .6rem; }
    .mr-flow li.is-final span{ color:#212529; font-weight:900; }
    .mr-flow li.is-final b{ color:#2b8a3e; font-size:1.2rem; }
    .mr-flow li.is-final.is-loss{ background:#fdecec; } .mr-flow li.is-final.is-loss b{ color:#d63939; }

    /* ── 월별 막대 ── */
    /* 월별 차트 (ApexCharts) */
    .mr-chart{ min-height:300px; margin:0 -.5rem; }
    .mr-chart .apexcharts-tooltip{ font-family:inherit; }
    .mr-chart .apexcharts-legend-text{ font-weight:700 !important; }

    /* ── 목록 (PC 표 / 모바일 카드) ── */
    .mr-table td, .mr-table th{ white-space:nowrap; vertical-align:middle; }
    .mr-table .is-num{ text-align:right; font-variant-numeric:tabular-nums; }
    .mr-table tfoot td{ font-weight:800; background:#f8f9fa; }
    .is-minus-txt{ color:#d63939; }
    .is-plus-txt{ color:#2b8a3e; font-weight:800; }
    .mr-cards{ display:none; }
    @media (max-width: 767.98px){
        .mr-desktop{ display:none; }
        .mr-cards{ display:flex; flex-direction:column; gap:.6rem; }
    }
    .mr-card{ border:1px solid #e9ecef; border-radius:14px; padding:.75rem .85rem; background:#fff; }
    .mr-card-head{ display:flex; justify-content:space-between; align-items:flex-start; gap:.5rem; }
    .mr-card-title{ font-weight:800; overflow-wrap:anywhere; }
    .mr-card-title a{ color:inherit; }
    .mr-card-meta{ font-size:.78rem; color:#868e96; font-weight:600; margin-top:.1rem; }
    .mr-card-big{ font-size:1.15rem; font-weight:900; white-space:nowrap; }
    .mr-card-grid{ display:grid; grid-template-columns:1fr 1fr; gap:.2rem .75rem; margin-top:.55rem; padding-top:.5rem; border-top:1px dashed #e9ecef; font-size:.82rem; }
    .mr-card-grid div{ display:flex; justify-content:space-between; gap:.3rem; }
    .mr-card-grid dt{ color:#868e96; font-weight:600; margin:0; }
    .mr-card-grid dd{ margin:0; font-weight:700; white-space:nowrap; }
    /* 행사 1건 내역 칩: 결제 유형 · 페이백 · 비용 항목 */
    .mr-detail{ display:flex; flex-direction:column; gap:.3rem; font-size:.78rem; }
    .mr-detail-row{ display:flex; flex-wrap:wrap; align-items:center; gap:.25rem .3rem; }
    .mr-detail-k{ flex:0 0 auto; min-width:3.6rem; font-weight:800; color:#868e96; }
    .mr-chip{ display:inline-flex; align-items:center; gap:.25rem; padding:.12rem .5rem; border-radius:999px; background:#f1f3f5; color:#495057; font-weight:700; white-space:nowrap; }
    .mr-chip b{ font-weight:900; }
    .mr-chip.is-N{ background:#f1f3f5; color:#495057; }
    .mr-chip.is-E{ background:#f3f0ff; color:#6741d9; }
    .mr-chip.is-F{ background:#e6fcf5; color:#087f5b; }
    .mr-chip.is-T{ background:#edf2ff; color:#3b5bdb; }
    .mr-chip.is-pb{ background:#fff0f6; color:#c2255c; }
    .mr-chip.is-cost{ background:#fff5f5; color:#c92a2a; }
    .mr-chip.is-none{ background:transparent; color:#adb5bd; padding-left:0; }
    /* +/− 는 글꼴마다 기준선이 달라 글자로 두면 위아래로 치우친다 → 가로·세로 막대(::before/::after)로 그려 정중앙에 둔다 */
    .mr-toggle{ position:relative; display:inline-block; vertical-align:middle; width:28px; height:28px; padding:0; border-radius:8px; border:1px solid #dee2e6; background:#fff; color:#495057; font-size:0; }
    .mr-toggle::before, .mr-toggle::after{ content:''; position:absolute; left:50%; top:50%; width:12px; height:2px; margin:-1px 0 0 -6px; border-radius:2px; background:currentColor; }
    .mr-toggle::after{ transform:rotate(90deg); transition:transform .15s; }
    .mr-toggle[aria-expanded="true"]::after{ transform:rotate(0deg); }
    .mr-toggle[aria-expanded="true"]{ background:#206bc4; border-color:#206bc4; color:#fff; }
    .mr-table tr.mr-ev-tr{ cursor:pointer; }
    .mr-table tr.mr-detail-tr{ display:none; }
    .mr-table tr.mr-detail-tr.is-open{ display:table-row; }
    .mr-card .mr-detail-wrap{ display:none; }
    .mr-card.is-open .mr-detail-wrap{ display:block; }
    .mr-card-toggle{ width:100%; margin-top:.5rem; min-height:36px; border-radius:9px; border:1px dashed #ced4da; background:#f8f9fa; color:#495057; font-size:.8rem; font-weight:800; }
    .mr-table tr.mr-detail-tr td{ border-top:0; padding-top:0; padding-bottom:.75rem; white-space:normal; }
    .mr-table tr.mr-ev-tr.is-open td{ border-bottom:0; background:#f8fbff; }
    .mr-table tr.mr-detail-tr td{ background:#f8fbff; }
    .mr-card .mr-detail{ margin-top:.55rem; padding-top:.5rem; border-top:1px dashed #e9ecef; }
    .mr-flow-chips{ display:flex; flex-wrap:wrap; gap:.25rem; margin-top:.3rem; font-size:.76rem; }
    .mr-gender{ font-size:.78rem; font-weight:700; color:#868e96; }
    .mr-gender .is-m{ color:#1c5aa6; }
    .mr-gender .is-f{ color:#c2255c; }
    .mr-type{ display:inline-block; padding:.1rem .45rem; border-radius:999px; font-size:.7rem; font-weight:800; }
    .mr-type.is-one{ background:#fff0f6; color:#c2255c; }
    .mr-type.is-wine{ background:#f3f0ff; color:#6741d9; }
    .mr-empty{ padding:1.6rem 1rem; text-align:center; color:#868e96; word-break:keep-all; border:1px dashed #dee2e6; border-radius:12px; }

    /* ── 운영 지출 ── */
    .mr-exp-form{ display:grid; gap:.5rem .5rem; align-items:end;
        grid-template-columns:170px 150px 140px minmax(0, 1fr) 160px minmax(0, 1fr) 120px;
        grid-template-areas:"sign date cat name amount memo btn"; }
    .mr-f{ display:flex; flex-direction:column; gap:.2rem; min-width:0; margin:0; }
    .mr-f-label{ font-size:.75rem; font-weight:800; color:#495057; }
    .mr-f-label small{ font-weight:600; color:#adb5bd; }
    .mr-f-sign{ grid-area:sign; } .mr-f-date{ grid-area:date; } .mr-f-cat{ grid-area:cat; } .mr-f-name{ grid-area:name; }
    .mr-f-amount{ grid-area:amount; } .mr-f-memo{ grid-area:memo; } .mr-f-btn{ grid-area:btn; }
    .mr-exp-form .form-control, .mr-exp-form .form-select, .mr-exp-form .btn, .mr-exp-form .input-group-text{ min-height:44px; }
    /* 태블릿: 2열 */
    @media (max-width: 1199.98px){
        .mr-exp-form{ grid-template-columns:minmax(0, 1fr) minmax(0, 1fr);
            grid-template-areas:"sign date" "cat amount" "name name" "memo memo" "btn btn"; }
        .mr-f-btn .mr-f-label{ display:none; }
    }
    /* 모바일: 구분(−/+)만 한 줄 전체, 나머지도 한 줄씩. 금액은 크게 */
    @media (max-width: 575.98px){
        .mr-exp-form{ grid-template-columns:minmax(0, 1fr) minmax(0, 1fr);
            grid-template-areas:"sign sign" "date cat" "name name" "amount amount" "memo memo" "btn btn"; gap:.6rem .5rem; }
        .mr-exp-form .form-control, .mr-exp-form .form-select, .mr-exp-form .btn, .mr-exp-form .input-group-text{ min-height:48px; font-size:16px; }
        .mr-f-amount .form-control{ font-size:1.15rem; font-weight:800; }
        .mr-f-btn .btn{ font-size:1rem; font-weight:800; }
    }
    .mr-sign{ display:grid; grid-template-columns:1fr 1fr; gap:.2rem; padding:.2rem; border-radius:10px; background:#f1f3f5; min-height:44px; }
    .mr-sign input{ position:absolute; opacity:0; pointer-events:none; }
    .mr-sign label{ display:flex; align-items:center; justify-content:center; margin:0; border-radius:8px; font-size:.95rem; font-weight:900; color:#868e96; cursor:pointer; white-space:nowrap; }
    .mr-sign input:checked + label.is-out{ background:#fa5252; color:#fff; }
    .mr-sign input:checked + label.is-in{ background:#40c057; color:#fff; }
    .mr-sign input:focus-visible + label{ outline:3px solid #74c0fc; }
    .mr-exp-form .form-control, .mr-exp-form .form-select, .mr-exp-form .btn{ min-height:44px; }
    .mr-exp-card{ border-left:4px solid #fa5252; }
    .mr-exp-card.is-in{ border-left-color:#40c057; }
    .mr-exp-card-top{ display:flex; justify-content:space-between; align-items:flex-start; gap:.5rem; }
    .mr-exp-card-memo{ margin-top:.3rem; padding:.4rem .55rem; border-radius:8px; background:#f8f9fa; font-size:.8rem; color:#495057; overflow-wrap:anywhere; }
    .mr-exp-card-actions{ display:grid; grid-template-columns:1fr 1fr; gap:.4rem; margin-top:.6rem; }
    .mr-exp-card-actions .btn{ min-height:44px; font-weight:700; }
    .mr-cat{ display:flex; flex-direction:column; gap:.4rem; }
    .mr-cat-row{ display:grid; grid-template-columns:90px minmax(0, 1fr) auto; align-items:center; gap:.5rem; font-size:.82rem; font-weight:700; }
    .mr-cat-bar{ height:10px; border-radius:999px; background:#f1f3f5; overflow:hidden; }
    .mr-cat-bar span{ display:block; height:100%; background:#fa5252; border-radius:999px; }
    .mr-cat-row b{ color:#d63939; white-space:nowrap; }
    .mr-cat-row.is-in b{ color:#2b8a3e; }
    .mr-cat-row.is-in .mr-cat-bar span{ background:#40c057; }

    /* ══════════ 모바일 (576px 미만) ══════════
       - 눌러야 하는 버튼은 최소 44px 높이 (손가락 터치 영역)
       - 금액이 잘리지 않게 가로 3칸 → 세로 줄(항목 왼쪽 · 금액 오른쪽)
       - 카드 머리의 버튼은 제목 아래 한 줄 전체 */
    @media (max-width: 575.98px){
        /* 조회 방식 · 기간 */
        .mr-mode button{ min-height:44px; }
        .mr-pick .btn{ min-height:44px; min-width:44px; }
        .mr-pick input, .mr-pick select{ min-height:44px; }

        /* 최종 순이익 히어로 */
        .mr-hero{ padding:1rem; }
        .mr-roi{ grid-template-columns:minmax(0, 1fr); gap:0; padding:.35rem .75rem; }
        .mr-roi-step{ display:flex; justify-content:space-between; align-items:center; gap:.5rem; padding:.45rem 0; }
        .mr-roi-step + .mr-roi-step{ border-top:1px dashed rgba(255,255,255,.35); }
        .mr-roi-step:not(:last-child)::after{ content:none; }
        .mr-roi small{ font-size:.8rem; }
        .mr-roi b{ font-size:1.05rem; overflow:visible; }
        .mr-roi-rate{ justify-content:space-between; }

        /* 계산 흐름: 칩이 많으면 금액이 밀리므로 금액을 위로, 칩은 아래 한 줄 전체 */
        .mr-flow li{ flex-wrap:wrap; align-items:flex-start; }
        .mr-flow li > span{ flex:1 1 0; min-width:0; }
        .mr-flow-chips{ width:100%; }

        /* 카드 머리: 제목 + 버튼을 위아래로 */
        .card-header.d-flex{ flex-wrap:wrap; }
        #mrExpandAll{ width:100%; min-height:44px; }

        /* 행사 카드 · 지출 카드 버튼 */
        .mr-card-toggle{ min-height:44px; font-size:.85rem; }
        .mr-card-head{ flex-wrap:wrap; }
        .mr-card-big{ font-size:1.05rem; }

        /* 운영 지출 입력: 배치는 .mr-exp-form 의 grid-template-areas 에서 */
        .mr-sign{ min-height:48px; }
        .mr-sign label{ font-size:1.05rem; }

        /* 분류별 합계 */
        .mr-cat-row{ grid-template-columns:76px minmax(0, 1fr) auto; font-size:.8rem; }

        /* 월별 차트: 높이만 줄인다 (차트가 폭에 맞춰 다시 그려짐) */
        .mr-chart{ min-height:260px; margin:0 -.75rem; }
    }
</style>

<div class="row row-cards">
    {{-- ① 조회 기간 --}}
    <div class="col-12">
        <div class="card">
            <div class="card-body mr-toolbar">
                <div class="mr-mode" role="tablist" aria-label="조회 방식">
                    <button type="button" data-mode="month" class="is-on">월</button>
                    <button type="button" data-mode="year">연</button>
                    <button type="button" data-mode="range">기간</button>
                </div>
                <div class="mr-pick" data-for="month">
                    <button type="button" class="btn btn-outline-secondary" data-step="-1" aria-label="이전 달"><i class="ti ti-chevron-left"></i></button>
                    <input type="text" class="form-control" id="mrMonth" readonly aria-label="조회 월">
                    <button type="button" class="btn btn-outline-secondary" data-step="1" aria-label="다음 달"><i class="ti ti-chevron-right"></i></button>
                </div>
                <div class="mr-pick d-none" data-for="year">
                    <button type="button" class="btn btn-outline-secondary" data-step="-1" aria-label="이전 해"><i class="ti ti-chevron-left"></i></button>
                    <select class="form-select" id="mrYear" aria-label="조회 연도"></select>
                    <button type="button" class="btn btn-outline-secondary" data-step="1" aria-label="다음 해"><i class="ti ti-chevron-right"></i></button>
                </div>
                <div class="mr-pick d-none" data-for="range">
                    <input type="text" class="form-control" id="mrRange" readonly placeholder="시작일 ~ 종료일" aria-label="조회 기간">
                </div>
            </div>
        </div>
    </div>

    {{-- ② 최종 순이익 + 계산 흐름 --}}
    <div class="col-12 col-xl-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="mr-hero" id="mrHero">
                    <div class="mr-hero-label"><span id="mrPeriodLabel"></span> 최종 순이익</div>
                    <div class="mr-hero-num" id="tFinal">0원</div>
                    <div class="mr-hero-sub">
                        <span>종료 행사 <span id="tEvents">0</span>건</span>
                        <span>이익률 <span id="tMargin">0</span>%</span>
                    </div>
                    {{-- 투자(행사 비용 + 운영 지출 + 100% 페이백 손해분) → 매출 → 최종 순이익 --}}
                    <div class="mr-roi">
                        <div class="mr-roi-step"><small>투자</small><b id="tInvest">0원</b></div>
                        <div class="mr-roi-step"><small>매출</small><b id="tSales">0원</b></div>
                        <div class="mr-roi-step"><small>최종 순이익</small><b id="tNet">0원</b></div>
                    </div>
                    <div class="mr-roi-rate">투자 대비 순이익 <b id="tRoi">-</b></div>
                </div>

                {{-- 투자 내역 (히어로 밖, 앰버 박스) --}}
                <div class="mr-invest">
                    <div class="mr-invest-title">투자 내역</div>
                    <dl class="m-0">
                        <div><dt>행사 비용</dt><dd id="iEventCost">0원</dd></div>
                        <div><dt>운영 지출 <small>(− 만, 수입 제외)</small></dt><dd id="iExpense">0원</dd></div>
                        <div><dt>100% 페이백 손해분 <small>(80% 초과 20%)</small></dt><dd id="iPaybackFull">0원</dd></div>
                        <div class="is-total"><dt>합계</dt><dd id="iTotal">0원</dd></div>
                    </dl>
                </div>
                <div class="mr-notice is-info d-none" id="mrPendingNotice"></div>
                <div class="mr-notice is-warn d-none" id="mrMissingNotice"></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-6">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-list-numbers me-1"></i> 어떻게 계산됐나요?</h3></div>
            <div class="card-body py-2">
                <ul class="mr-flow">
                    <li><span>매출<small>종료된 행사 신청자가 결제한 금액 합계 (노쇼 포함)</small></span><b id="fGross">0원</b></li>
                    <li class="is-minus"><span>플랫폼 수수료</span><b id="fFee">0원</b></li>
                    <li class="is-minus"><span>페이백<span class="mr-flow-chips" id="fPaybackChips"></span></span><b id="fPayback">0원</b></li>
                    <li class="is-minus"><span>행사 비용<small>각 행사 매출 화면에서 입력</small><span class="mr-flow-chips" id="fCostChips"></span></span><b id="fEventCost">0원</b></li>
                    <li class="is-sub"><span>= 행사 순이익</span><b id="fEventProfit">0원</b></li>
                    <li id="fExpenseRow"><span>운영 지출 · 수입<small>아래 운영 지출에서 입력 (− 지출 / + 수입)</small></span><b id="fExpense">0원</b></li>
                    <li class="is-final" id="fFinalRow"><span>= 최종 순이익</span><b id="fFinal">0원</b></li>
                </ul>
            </div>
        </div>
    </div>

    {{-- ③ 월별 (연·기간 조회일 때) --}}
    <div class="col-12 d-none" id="mrMonthsCard">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-chart-bar me-1"></i> 월별 매출 · 투자 · 최종 순이익</h3></div>
            <div class="card-body">
                <div class="mr-chart" id="mrChart"></div>
                <div class="table-responsive mt-3 mr-desktop">
                    <table class="table table-sm table-hover mr-table">
                        <thead>
                            <tr>
                                <th>월</th>
                                <th class="is-num">행사</th>
                                <th class="is-num">매출</th>
                                <th class="is-num">수수료·페이백</th>
                                <th class="is-num">행사 비용</th>
                                <th class="is-num">행사 순이익</th>
                                <th class="is-num">운영 지출</th>
                                <th class="is-num">최종 순이익</th>
                            </tr>
                        </thead>
                        <tbody id="mrMonthsBody"></tbody>
                        <tfoot id="mrMonthsFoot"></tfoot>
                    </table>
                </div>
                <div class="mr-cards mt-3" id="mrMonthsCards"></div>
            </div>
        </div>
    </div>

    {{-- ④ 행사별 --}}
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center gap-2">
                <h3 class="card-title mb-0"><i class="ti ti-calendar-event me-1"></i> 종료된 행사별 매출</h3>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="mrExpandAll" aria-expanded="false"><i class="ti ti-arrows-vertical me-1"></i>모두 펼치기</button>
            </div>
            <div class="card-body">
                <div class="text-secondary small mb-2">행사 매출 화면과 같은 계산이에요. <b>+</b> 를 누르면 결제 유형 · 페이백 · 행사 비용 내역이 펼쳐지고, 행사명을 누르면 그 행사의 매출 화면으로 이동해요.</div>
                <div class="table-responsive mr-desktop">
                    <table class="table table-sm table-hover mr-table">
                        <thead>
                            <tr>
                                <th style="width:40px"></th>
                                <th>일시</th>
                                <th>행사</th>
                                <th class="is-num">신청</th>
                                <th class="is-num">매출</th>
                                <th class="is-num">수수료</th>
                                <th class="is-num">페이백</th>
                                <th class="is-num">행사 비용</th>
                                <th class="is-num">순이익</th>
                            </tr>
                        </thead>
                        <tbody id="mrEventsBody"></tbody>
                    </table>
                </div>
                <div class="mr-cards" id="mrEventsCards"></div>
            </div>
        </div>
    </div>

    {{-- ⑤ 운영 지출 --}}
    <div class="col-12">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-receipt me-1"></i> 운영 지출</h3></div>
            <div class="card-body">
                <div class="text-secondary small mb-2">광고비·구독료·소모품처럼 <b>특정 행사에 묶이지 않는 돈</b>을 적어요. <b class="text-danger">−</b> 는 지출(최종 순이익에서 뺌), <b class="text-success">+</b> 는 환급·제휴비 같은 수입(더함)이에요. 대관비처럼 행사 하나에 쓴 돈은 그 행사 매출 화면의 <b>비용</b>에 적어 주세요. (두 곳에 적으면 두 번 빠져요)</div>
                {{-- 입력 칸마다 라벨을 두고, 화면 폭에 따라 grid-template-areas 로 배치만 바꾼다 (PC 1줄 · 태블릿 2열 · 모바일 세로) --}}
                <form class="mr-exp-form" id="mrExpForm" autocomplete="off">
                    <input type="hidden" name="id" value="">
                    <div class="mr-f mr-f-sign">
                        <span class="mr-f-label">구분</span>
                        <div class="mr-sign" role="radiogroup" aria-label="지출 또는 수입">
                            <input type="radio" name="type" id="mrTypeOut" value="O" checked><label for="mrTypeOut" class="is-out" title="지출 (최종 순이익에서 뺌)">− 지출</label>
                            <input type="radio" name="type" id="mrTypeIn" value="I"><label for="mrTypeIn" class="is-in" title="수입 (최종 순이익에 더함)">+ 수입</label>
                        </div>
                    </div>
                    <label class="mr-f mr-f-date">
                        <span class="mr-f-label">날짜</span>
                        <input type="text" class="form-control" name="spent_on" id="mrExpDate" readonly placeholder="날짜 선택">
                    </label>
                    <label class="mr-f mr-f-cat">
                        <span class="mr-f-label">분류</span>
                        <select class="form-select" name="category">
                            @foreach ($categories as $category)
                                <option value="{{ $category }}">{{ $category }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="mr-f mr-f-name">
                        <span class="mr-f-label">항목명</span>
                        <input type="text" class="form-control" name="name" maxlength="50" placeholder="예: 인스타 광고" required>
                    </label>
                    <label class="mr-f mr-f-amount">
                        <span class="mr-f-label">금액</span>
                        <div class="input-group">
                            <input type="text" class="form-control money-input text-end" name="amount" inputmode="numeric" placeholder="0" required>
                            <span class="input-group-text">원</span>
                        </div>
                    </label>
                    <label class="mr-f mr-f-memo">
                        <span class="mr-f-label">메모 <small>(선택)</small></span>
                        <input type="text" class="form-control" name="memo" maxlength="200" placeholder="메모">
                    </label>
                    <div class="mr-f mr-f-btn">
                        <span class="mr-f-label">&nbsp;</span>
                        <div class="d-flex gap-1">
                            <button type="submit" class="btn btn-primary flex-fill" id="mrExpSubmit"><i class="ti ti-plus me-1"></i>추가</button>
                            <button type="button" class="btn btn-outline-secondary d-none" id="mrExpCancel">취소</button>
                        </div>
                    </div>
                </form>

                <div class="mr-cat mt-3" id="mrCategory"></div>

                <div class="table-responsive mt-3 mr-desktop">
                    <table class="table table-sm table-hover mr-table">
                        <thead>
                            <tr>
                                <th>지출일</th>
                                <th>분류</th>
                                <th>항목</th>
                                <th class="is-num">금액</th>
                                <th>메모</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="mrExpBody"></tbody>
                    </table>
                </div>
                <div class="mr-cards mt-3" id="mrExpCards"></div>
            </div>
        </div>
    </div>

    {{-- ⚠️ 위험 구역 [운영 전용]: 운영 → 개발 DB 덮어쓰기 (행사 목록과 같은 파셜) --}}
    @include('admin.rotation._syncDevPanel', ['canSyncToDev' => $canSyncToDev])
</div>

<script>
    $(document).ready(function(){
        var DATA_URL       = @json(route('admin.finance.monthlyRevenue.data'));
        var EXP_STORE_URL  = @json(route('admin.finance.monthlyRevenue.expenses.store'));
        var EXP_UPDATE_TPL = @json(route('admin.finance.monthlyRevenue.expenses.update', '__ID__'));
        var EXP_DELETE_TPL = @json(route('admin.finance.monthlyRevenue.expenses.delete', '__ID__'));
        var MAX_MONTHS     = {{ $maxMonths }};

        var state = { mode: 'month', month: null, range: null, expenses: [] };

        function esc(v){ return $('<div>').text(v == null ? '' : v).html(); }
        function won(n){ return (Number(n) || 0).toLocaleString('ko-KR') + '원'; }
        function minus(n){ return Number(n) > 0 ? '-' + won(n) : won(0); }
        function signed(n){ return (n < 0 ? '-' : '') + won(Math.abs(n || 0)); }
        function short(n){ var a = Math.abs(n || 0); var v = a >= 10000 ? Math.round(a / 10000).toLocaleString('ko-KR') + '만' : a.toLocaleString('ko-KR'); return (n < 0 ? '-' : '') + v; }
        function digits(v){ var d = String(v == null ? '' : v).replace(/[^\d]/g, ''); return d === '' ? null : parseInt(d, 10); }
        function ajaxError(xhr){ alert(xhr?.responseJSON?.error?.message ?? xhr?.responseJSON?.msg ?? '오류가 발생했습니다.'); }
        function pad(n){ return String(n).padStart(2, '0'); }
        function ymd(d){ return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
        function ym(d){ return d.getFullYear() + '-' + pad(d.getMonth() + 1); }
        // 행사 1건 내역: 결제 유형(얼리버드 할인율 포함) · 페이백(비율별 인원·금액) · 비용 항목
        function payTypeChips(list){
            return list.map(function(p){
                var extra = '';
                if (p.code === 'E' && p.rates && p.rates.length) {
                    extra = ' (' + p.rates.map(function(r){ return esc(r.platform) + ' -' + r.rate + '%'; }).join(', ') + ')';
                }
                return '<span class="mr-chip is-' + p.code + '">' + esc(p.label) + ' <b>' + p.people + '명</b>' + extra + '</span>';
            }).join('');
        }
        function paybackChips(list){
            if (!list.length) { return '<span class="mr-chip is-none">없음</span>'; }
            return list.map(function(p){
                return '<span class="mr-chip is-pb"><span class="mr-chip is-' + esc(p.pay_type) + '" style="padding:0 .4rem">' + esc(p.pay_label) + '</span>'
                    + p.rate + '% <b>' + p.people + '명</b> ' + minus(p.amount)
                    + (p.done < p.people ? ' · 미입금 ' + (p.people - p.done) + '명' : '') + '</span>';
            }).join('');
        }
        function costChips(list){
            if (!list.length) { return '<span class="mr-chip is-none">입력 안 함</span>'; }
            return list.map(function(c){ return '<span class="mr-chip is-cost">' + esc(c.name) + ' ' + won(c.amount) + '</span>'; }).join('');
        }
        function detailHtml(e){
            return '<div class="mr-detail">'
                + '<div class="mr-detail-row"><span class="mr-detail-k">결제 유형</span>' + payTypeChips(e.pay_types) + '</div>'
                + '<div class="mr-detail-row"><span class="mr-detail-k">페이백</span>' + paybackChips(e.paybacks) + '</div>'
                + '<div class="mr-detail-row"><span class="mr-detail-k">행사 비용</span>' + costChips(e.costs) + '</div>'
                + '</div>';
        }
        function peopleText(e){ return e.people + '명 <span class="mr-gender"><span class="is-m">남 ' + e.male + '</span> · <span class="is-f">여 ' + e.female + '</span></span>'; }
        function typeBadge(e){ return '<span class="mr-type ' + (e.type === 'one' ? 'is-one' : 'is-wine') + '">' + esc(e.type_label) + '</span>'; }

        $(document).on('input', '.money-input', function(){
            var n = digits(this.value);
            this.value = n === null ? '' : n.toLocaleString('ko-KR');
        });

        /* ===== 조회 기간 (flatpickr) ===== */
        var now = new Date();
        var locale = (flatpickr.l10ns && flatpickr.l10ns.ko) ? flatpickr.l10ns.ko : 'default';

        // 주소의 쿼리파라미터로 처음 조회 기간을 정한다. (API 와 같은 이름)
        //  ?mode=month&month=2026-11 · ?mode=year&year=2026 · ?mode=range&from=2026-01-01&to=2026-06-30
        //  값이 없거나 형식이 틀리면 이번 달로 시작한다.
        var qs = new URLSearchParams(window.location.search);
        function parseYmd(v){
            var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v || '');
            return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null;
        }
        var qMonth = /^(\d{4})-(\d{2})$/.exec(qs.get('month') || '');
        var qYear  = /^\d{4}$/.test(qs.get('year') || '') ? qs.get('year') : null;
        var qFrom  = parseYmd(qs.get('from'));
        var qTo    = parseYmd(qs.get('to'));
        var qMode  = qs.get('mode');
        if (!qMode) { qMode = qFrom && qTo ? 'range' : (qYear ? 'year' : 'month'); }
        if (['month', 'year', 'range'].indexOf(qMode) === -1) { qMode = 'month'; }
        if (qMode === 'range' && !(qFrom && qTo && qFrom <= qTo)) { qMode = 'month'; }

        state.mode  = qMode;
        state.month = qMonth ? new Date(+qMonth[1], +qMonth[2] - 1, 1) : new Date(now.getFullYear(), now.getMonth(), 1);
        var monthPicker = flatpickr('#mrMonth', {
            locale: locale,
            disableMobile: true,
            defaultDate: state.month,
            plugins: [new monthSelectPlugin({ shorthand: false, dateFormat: 'Y-m', altFormat: 'Y년 n월', theme: 'light' })],
            altInput: true,
            altInputClass: 'form-control',
            onChange: function(sel){ if (sel[0]) { state.month = sel[0]; load(); } },
        });

        state.range = qMode === 'range' ? [qFrom, qTo] : [new Date(now.getFullYear(), 0, 1), now];
        var rangePicker = flatpickr('#mrRange', {
            locale: locale,
            disableMobile: true,
            mode: 'range',
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'Y.m.d',
            altInputClass: 'form-control',
            defaultDate: state.range,
            onClose: function(sel){
                if (sel.length !== 2) { return; }
                var months = (sel[1].getFullYear() - sel[0].getFullYear()) * 12 + sel[1].getMonth() - sel[0].getMonth() + 1;
                if (months > MAX_MONTHS) { alert('기간은 최대 ' + MAX_MONTHS + '개월까지 조회할 수 있어요.'); rangePicker.setDate(state.range, false); return; }
                state.range = sel;
                load();
            },
        });

        for (var y = now.getFullYear() + 1; y >= 2024; y--) { $('#mrYear').append('<option value="' + y + '">' + y + '년</option>'); }
        if (qYear && !$('#mrYear option[value="' + qYear + '"]').length) {
            $('#mrYear').append('<option value="' + qYear + '">' + qYear + '년</option>');
        }
        $('#mrYear').val(qYear || String(now.getFullYear())).on('change', load);

        function showMode(mode){
            state.mode = mode;
            $('.mr-mode button').removeClass('is-on').filter('[data-mode="' + mode + '"]').addClass('is-on');
            $('.mr-pick').addClass('d-none');
            $('.mr-pick[data-for="' + mode + '"]').removeClass('d-none');
        }
        showMode(state.mode);
        $('.mr-mode button').on('click', function(){
            showMode($(this).data('mode'));
            load();
        });
        $('[data-for="month"] [data-step]').on('click', function(){
            var d = new Date(state.month.getFullYear(), state.month.getMonth() + Number($(this).data('step')), 1);
            monthPicker.setDate(d, true);
        });
        $('[data-for="year"] [data-step]').on('click', function(){
            var next = String(Number($('#mrYear').val()) + Number($(this).data('step')));
            if ($('#mrYear option[value="' + next + '"]').length) { $('#mrYear').val(next).trigger('change'); }
        });

        function params(){
            if (state.mode === 'year') { return { mode: 'year', year: $('#mrYear').val() }; }
            if (state.mode === 'range') { return { mode: 'range', from: ymd(state.range[0]), to: ymd(state.range[1]) }; }
            return { mode: 'month', month: ym(state.month) };
        }

        /* ===== 불러오기 ===== */
        function load(){
            var p = params();
            // 지금 보는 기간을 주소에 남긴다. (새로고침 · 링크 공유 시 같은 기간으로 열림, 뒤로가기 기록은 쌓지 않음)
            history.replaceState(null, '', window.location.pathname + '?' + $.param(p));
            $.getJSON(DATA_URL, p).done(function(res){
                $('#mrPeriodLabel').text(res.period.label);
                renderSummary(res.totals, res.pending_events);
                $('#fPaybackChips').html((res.payback_rates || []).length ? paybackChips(res.payback_rates) : '');
                $('#fCostChips').html((res.cost_items || []).length ? costChips(res.cost_items) : '');
                renderMonths(res.months, res.totals);
                renderEvents(res.events);
                $('#mrExpandAll').attr('aria-expanded', 'false').html('<i class="ti ti-arrows-vertical me-1"></i>모두 펼치기');
                state.expenses = res.expenses || [];
                renderExpenses(res.by_category || []);
            }).fail(ajaxError);
        }

        function renderSummary(t, pending){
            var loss = t.final < 0;
            $('#mrHero').toggleClass('is-loss', loss);
            $('#tFinal').text(signed(t.final));
            $('#tEvents').text(t.events);
            $('#tMargin').text(t.gross > 0 ? Math.round(t.final * 1000 / t.gross) / 10 : 0);

            // 투자 대비 순이익: 투자 = 행사 비용 + 운영 지출(− 만) + 100% 페이백 손해분 20% (서버 계산), 최종 순이익 = final
            var invest = t.invest || 0;
            $('#tInvest').text(won(invest));
            $('#tSales').text(won(t.gross));
            $('#iEventCost').text(won(t.event_cost));
            $('#iExpense').text(won(t.expense_out));
            $('#iPaybackFull').text(won(t.payback_full));
            $('#iTotal').text(won(invest));
            $('#tNet').text(signed(t.final));
            $('#tRoi').text(invest > 0 ? (t.final < 0 ? '' : '+') + (Math.round(t.final * 1000 / invest) / 10) + '%' : '-');

            $('#fGross').text(won(t.gross));
            $('#fFee').text(minus(t.platform_fee));
            $('#fPayback').text(minus(t.payback));
            $('#fEventCost').text(minus(t.event_cost));
            $('#fEventProfit').text(signed(t.event_profit));
            // 운영 지출·수입: expense = 지출 - 수입. 최종 순이익 쪽에서 보면 -expense 만큼 바뀐다.
            $('#fExpense').text(signed(-t.expense));
            $('#fExpenseRow').toggleClass('is-minus', t.expense > 0);
            $('#fFinal').text(signed(t.final));
            $('#fFinalRow').toggleClass('is-loss', loss);

            $('#mrPendingNotice').toggleClass('d-none', !pending)
                .html('<i class="ti ti-info-circle me-1"></i>아직 종료되지 않은 행사 <b>' + pending + '건</b>은 빠져 있어요. 행사를 종료하면 여기에 더해져요.');
            $('#mrMissingNotice').toggleClass('d-none', !t.missing)
                .html('<i class="ti ti-alert-triangle me-1"></i>참가비나 이체 금액이 비어 0원으로 계산한 신청자가 <b>' + t.missing + '명</b> 있어요. 아래 ⚠️ 행사에서 확인해 주세요.');
        }

        /* ===== 월별 차트 (ApexCharts) =====
         *  막대: 매출(파랑) · 투자(앰버) / 선: 최종 순이익(초록, 적자면 0 아래로)
         *  같은 차트를 다시 쓰고 데이터만 바꾼다. (조회 기간을 바꿀 때마다 새로 만들지 않음) */
        var chart = null;
        function renderChart(months){
            var labels = months.map(function(m){
                return months.length > 12 ? m.month.slice(2).replace('-', '.') : Number(m.month.slice(5)) + '월';
            });
            var series = [
                { name: '매출',        type: 'column', data: months.map(function(m){ return m.gross; }) },
                { name: '투자',        type: 'column', data: months.map(function(m){ return m.invest; }) },
                { name: '최종 순이익', type: 'line',   data: months.map(function(m){ return m.final; }) },
            ];
            if (chart) {
                chart.updateOptions({ xaxis: { categories: labels } }, false, false);
                chart.updateSeries(series);
                return;
            }
            chart = new ApexCharts(document.getElementById('mrChart'), {
                chart:       { height: 300, type: 'line', fontFamily: 'inherit', parentHeightOffset: 0, toolbar: { show: false }, zoom: { enabled: false }, animations: { speed: 300 } },
                series:      series,
                colors:      ['#206bc4', '#f59f00', '#2fb344'],
                stroke:      { width: [0, 0, 3], curve: 'smooth' },
                markers:     { size: 4, strokeWidth: 2, hover: { size: 6 } },
                plotOptions: { bar: { columnWidth: '55%', borderRadius: 4 } },
                dataLabels:  { enabled: false },
                grid:        { strokeDashArray: 4, padding: { left: 4, right: 4 } },
                legend:      { position: 'top', horizontalAlign: 'left', fontSize: '13px', markers: { radius: 12 } },
                xaxis:       { categories: labels, axisBorder: { show: false }, axisTicks: { show: false }, labels: { style: { fontWeight: 700 } } },
                yaxis:       { labels: { formatter: function(v){ return short(Math.round(v)); } } },
                tooltip:     { shared: true, intersect: false, y: { formatter: function(v){ return signed(v); } } },
                annotations: { yaxis: [{ y: 0, borderColor: '#adb5bd', strokeDashArray: 0 }] },
                responsive:  [{ breakpoint: 576, options: { chart: { height: 260 }, legend: { fontSize: '12px' }, plotOptions: { bar: { columnWidth: '70%' } }, markers: { size: 3 } } }],
            });
            chart.render();
        }

        function renderMonths(months, t){
            $('#mrMonthsCard').toggleClass('d-none', state.mode === 'month');
            if (state.mode === 'month') { return; }

            renderChart(months);

            function row(m){
                return '<tr>'
                    + '<td>' + esc(m.label) + '</td>'
                    + '<td class="is-num">' + m.events + '건</td>'
                    + '<td class="is-num">' + won(m.gross) + '</td>'
                    + '<td class="is-num is-minus-txt">' + minus(m.platform_fee + m.payback) + '</td>'
                    + '<td class="is-num is-minus-txt">' + minus(m.event_cost) + '</td>'
                    + '<td class="is-num">' + signed(m.event_profit) + '</td>'
                    + '<td class="is-num ' + (m.expense > 0 ? 'is-minus-txt' : (m.expense < 0 ? 'is-plus-txt' : '')) + '">' + signed(-m.expense) + '</td>'
                    + '<td class="is-num ' + (m.final < 0 ? 'is-minus-txt' : 'is-plus-txt') + '">' + signed(m.final) + '</td>'
                    + '</tr>';
            }
            $('#mrMonthsBody').html(months.map(row).join(''));
            $('#mrMonthsFoot').html(row(t));

            $('#mrMonthsCards').html(months.map(function(m){
                return '<div class="mr-card">'
                    + '<div class="mr-card-head"><div><div class="mr-card-title">' + esc(m.label) + '</div><div class="mr-card-meta">종료 행사 ' + m.events + '건</div></div>'
                    + '<div class="mr-card-big ' + (m.final < 0 ? 'is-minus-txt' : 'is-plus-txt') + '">' + signed(m.final) + '</div></div>'
                    + '<dl class="mr-card-grid">'
                    +   '<div><dt>행사 순이익</dt><dd>' + signed(m.event_profit) + '</dd></div>'
                    +   '<div><dt>운영 지출·수입</dt><dd class="' + (m.expense > 0 ? 'is-minus-txt' : (m.expense < 0 ? 'is-plus-txt' : '')) + '">' + signed(-m.expense) + '</dd></div>'
                    + '</dl></div>';
            }).join(''));
        }

        function renderEvents(events){
            if (!events.length) {
                var empty = '<div class="mr-empty">이 기간에 종료된 행사가 없어요.</div>';
                $('#mrEventsBody').html('<tr><td colspan="9">' + empty + '</td></tr>');
                $('#mrEventsCards').html(empty);
                return;
            }
            $('#mrEventsBody').html(events.map(function(e){
                return '<tr class="mr-ev-tr" data-ev="' + e.id + '">'
                    + '<td><button type="button" class="mr-toggle" aria-expanded="false" aria-label="내역 펼치기"></button></td>'
                    + '<td>' + esc(e.date) + '</td>'
                    + '<td><a href="' + esc(e.revenue_url) + '">' + (e.missing ? '⚠️ ' : '') + esc(e.title) + '</a> ' + typeBadge(e) + '</td>'
                    + '<td class="is-num">' + peopleText(e) + '</td>'
                    + '<td class="is-num">' + won(e.gross) + '</td>'
                    + '<td class="is-num is-minus-txt">' + minus(e.platform_fee) + '</td>'
                    + '<td class="is-num is-minus-txt">' + minus(e.payback) + '</td>'
                    + '<td class="is-num is-minus-txt">' + minus(e.event_cost) + '</td>'
                    + '<td class="is-num ' + (e.event_profit < 0 ? 'is-minus-txt' : 'is-plus-txt') + '">' + signed(e.event_profit) + '</td>'
                    + '</tr>'
                    + '<tr class="mr-detail-tr" data-ev-detail="' + e.id + '"><td></td><td colspan="8">' + detailHtml(e) + '</td></tr>';
            }).join(''));
            $('#mrEventsCards').html(events.map(function(e){
                return '<div class="mr-card">'
                    + '<div class="mr-card-head"><div>'
                    +   '<div class="mr-card-title"><a href="' + esc(e.revenue_url) + '">' + (e.missing ? '⚠️ ' : '') + esc(e.title) + '</a></div>'
                    +   '<div class="mr-card-meta">' + esc(e.date) + ' · ' + peopleText(e) + ' ' + typeBadge(e) + '</div>'
                    + '</div><div class="mr-card-big ' + (e.event_profit < 0 ? 'is-minus-txt' : 'is-plus-txt') + '">' + signed(e.event_profit) + '</div></div>'
                    + '<dl class="mr-card-grid">'
                    +   '<div><dt>매출</dt><dd>' + won(e.gross) + '</dd></div>'
                    +   '<div><dt>수수료</dt><dd class="is-minus-txt">' + minus(e.platform_fee) + '</dd></div>'
                    +   '<div><dt>페이백</dt><dd class="is-minus-txt">' + minus(e.payback) + '</dd></div>'
                    +   '<div><dt>행사 비용</dt><dd class="is-minus-txt">' + minus(e.event_cost) + '</dd></div>'
                    + '</dl>'
                    + '<button type="button" class="mr-card-toggle" aria-expanded="false">+ 결제 유형 · 페이백 · 비용 내역</button>'
                    + '<div class="mr-detail-wrap">' + detailHtml(e) + '</div>'
                    + '</div>';
            }).join(''));
        }

        // 운영 지출 1건 금액: 지출은 빨간 -, 수입은 초록 +
        function expAmount(e){
            return e.type === 'I'
                ? '<span class="is-plus-txt">+' + won(e.amount) + '</span>'
                : '<span class="is-minus-txt">' + minus(e.amount) + '</span>';
        }
        function renderExpenses(byCategory){
            var max = 1;
            // 분류별 합계는 부호 있는 값 (수입 +, 지출 -)
            byCategory.forEach(function(c){ max = Math.max(max, Math.abs(c.amount)); });
            $('#mrCategory').html(byCategory.map(function(c){
                return '<div class="mr-cat-row' + (c.amount > 0 ? ' is-in' : '') + '"><span>' + esc(c.category) + '</span>'
                    + '<div class="mr-cat-bar"><span style="width:' + Math.round(Math.abs(c.amount) / max * 100) + '%"></span></div>'
                    + '<b>' + (c.amount > 0 ? '+' : '') + signed(c.amount) + '</b></div>';
            }).join(''));

            if (!state.expenses.length) {
                var empty = '<div class="mr-empty">이 기간에 적은 운영 지출·수입이 없어요.</div>';
                $('#mrExpBody').html('<tr><td colspan="6">' + empty + '</td></tr>');
                $('#mrExpCards').html(empty);
                return;
            }
            function actions(e){
                return '<button type="button" class="btn btn-sm btn-outline-secondary mr-exp-edit" data-id="' + e.id + '" aria-label="수정"><i class="ti ti-pencil"></i></button> '
                    + '<button type="button" class="btn btn-sm btn-outline-danger mr-exp-del" data-id="' + e.id + '" aria-label="삭제"><i class="ti ti-trash"></i></button>';
            }
            $('#mrExpBody').html(state.expenses.map(function(e){
                return '<tr>'
                    + '<td>' + esc(e.spent_on) + '</td>'
                    + '<td><span class="badge bg-secondary-lt">' + esc(e.category) + '</span></td>'
                    + '<td>' + esc(e.name) + '</td>'
                    + '<td class="is-num">' + expAmount(e) + '</td>'
                    + '<td class="text-secondary">' + esc(e.memo) + '</td>'
                    + '<td class="text-end">' + actions(e) + '</td>'
                    + '</tr>';
            }).join(''));
            // 모바일 카드: 금액(큰 글씨) · 항목명 → 날짜·분류 → 메모 → [수정][삭제] 버튼 한 줄 (버튼은 글자와 함께 44px 이상)
            $('#mrExpCards').html(state.expenses.map(function(e){
                return '<div class="mr-card mr-exp-card' + (e.type === 'I' ? ' is-in' : '') + '">'
                    + '<div class="mr-exp-card-top">'
                    +   '<div class="mr-card-title">' + esc(e.name) + '</div>'
                    +   '<div class="mr-card-big">' + expAmount(e) + '</div>'
                    + '</div>'
                    + '<div class="mr-card-meta">' + esc(e.spent_on) + ' · <span class="badge bg-secondary-lt">' + esc(e.category) + '</span>'
                    +   ' · ' + (e.type === 'I' ? '<b class="is-plus-txt">수입</b>' : '<b class="is-minus-txt">지출</b>') + '</div>'
                    + (e.memo ? '<div class="mr-exp-card-memo">' + esc(e.memo) + '</div>' : '')
                    + '<div class="mr-exp-card-actions">'
                    +   '<button type="button" class="btn btn-outline-secondary mr-exp-edit" data-id="' + e.id + '"><i class="ti ti-pencil me-1"></i>수정</button>'
                    +   '<button type="button" class="btn btn-outline-danger mr-exp-del" data-id="' + e.id + '"><i class="ti ti-trash me-1"></i>삭제</button>'
                    + '</div>'
                    + '</div>';
            }).join(''));
        }

        /* ===== 행사별 내역 펼치기 ===== */
        function setRow($tr, open){
            $tr.toggleClass('is-open', open);
            $tr.find('.mr-toggle').attr('aria-expanded', open ? 'true' : 'false').attr('aria-label', open ? '내역 접기' : '내역 펼치기');
            $('#mrEventsBody [data-ev-detail="' + $tr.data('ev') + '"]').toggleClass('is-open', open);
        }
        function setCard($card, open){
            $card.toggleClass('is-open', open);
            $card.find('.mr-card-toggle').attr('aria-expanded', open ? 'true' : 'false')
                .text((open ? '− ' : '+ ') + '결제 유형 · 페이백 · 비용 내역');
        }
        // 행 아무 곳이나 눌러도 펼친다. (행사명 링크는 그대로 이동)
        $(document).on('click', '#mrEventsBody tr.mr-ev-tr', function(e){
            if ($(e.target).closest('a').length) { return; }
            setRow($(this), !$(this).hasClass('is-open'));
        });
        $(document).on('click', '#mrEventsCards .mr-card-toggle', function(){
            var $card = $(this).closest('.mr-card');
            setCard($card, !$card.hasClass('is-open'));
        });
        $('#mrExpandAll').on('click', function(){
            var open = $(this).attr('aria-expanded') !== 'true';
            $(this).attr('aria-expanded', open ? 'true' : 'false')
                .html('<i class="ti ti-arrows-vertical me-1"></i>' + (open ? '모두 접기' : '모두 펼치기'));
            $('#mrEventsBody tr.mr-ev-tr').each(function(){ setRow($(this), open); });
            $('#mrEventsCards .mr-card').each(function(){ setCard($(this), open); });
        });

        /* ===== 운영 지출 추가 · 수정 · 삭제 ===== */
        var $form      = $('#mrExpForm');
        var datePicker = flatpickr('#mrExpDate', {
            locale: locale,
            disableMobile: true,
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'Y.m.d (D)',
            altInputClass: 'form-control',
            defaultDate: now,
        });

        function resetForm(){
            $form[0].reset();
            $form.find('[name=id]').val('');
            datePicker.setDate(now, false);
            $('#mrExpSubmit').html('<i class="ti ti-plus me-1"></i>추가');
            $('#mrExpCancel').addClass('d-none');
        }

        $form.on('submit', function(e){
            e.preventDefault();
            var id   = $form.find('[name=id]').val();
            var data = {
                spent_on: $form.find('[name=spent_on]').val(),
                type:     $form.find('[name=type]:checked').val(),
                category: $form.find('[name=category]').val(),
                name:     $form.find('[name=name]').val(),
                amount:   $form.find('[name=amount]').val(),
                memo:     $form.find('[name=memo]').val(),
            };
            $.ajax({
                url:     id ? EXP_UPDATE_TPL.replace('__ID__', id) : EXP_STORE_URL,
                type:    id ? 'PUT' : 'POST',
                data:    data,
                success: function(){ resetForm(); load(); },
                error:   ajaxError,
            });
        });

        $('#mrExpCancel').on('click', resetForm);

        $(document).on('click', '.mr-exp-edit', function(){
            var id = Number($(this).data('id'));
            var e  = state.expenses.find(function(x){ return x.id === id; });
            if (!e) { return; }
            $form.find('[name=id]').val(e.id);
            $form.find('[name=type][value="' + (e.type === 'I' ? 'I' : 'O') + '"]').prop('checked', true);
            datePicker.setDate(e.spent_on, false);
            $form.find('[name=category]').val(e.category);
            $form.find('[name=name]').val(e.name);
            $form.find('[name=amount]').val(Number(e.amount).toLocaleString('ko-KR'));
            $form.find('[name=memo]').val(e.memo || '');
            $('#mrExpSubmit').html('<i class="ti ti-check me-1"></i>수정');
            $('#mrExpCancel').removeClass('d-none');
            $form[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        });

        $(document).on('click', '.mr-exp-del', function(){
            if (!confirm('이 항목을 삭제할까요?')) { return; }
            $.ajax({
                url:     EXP_DELETE_TPL.replace('__ID__', $(this).data('id')),
                type:    'DELETE',
                success: function(){ load(); },
                error:   ajaxError,
            });
        });

        load();
    });
</script>
@endsection
