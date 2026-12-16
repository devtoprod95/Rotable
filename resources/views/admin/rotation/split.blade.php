@extends('layouts.app')

@section('title', 'N빵 계산기')

@section('content')
<div class="row row-cards mt-2" id="split-app">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">
                    <i class="ti ti-arrows-split text-green me-1"></i> N빵 계산기
                    <div class="fs-5 fw-normal mt-1" id="split-desc"></div>
                </h3>
            </div>

            <div class="card-body">
                {{-- 모드 토글 + 액션 (모바일: 한 줄 2개씩 꽉 차게) --}}
                <div class="row g-2 mb-3">
                    <div class="col-12 col-md-6">
                        <div class="split-modes" role="group" aria-label="정산 방식 선택">
                            <input type="radio" class="btn-check" name="split-mode" id="split-mode-event" value="event" autocomplete="off" checked>
                            <label class="btn btn-outline-green" for="split-mode-event"><i class="ti ti-calendar-dollar me-1"></i> 행사별 수입 N빵</label>

                            <input type="radio" class="btn-check" name="split-mode" id="split-mode-income" value="income" autocomplete="off">
                            <label class="btn btn-outline-primary" for="split-mode-income"><i class="ti ti-coin me-1"></i> 수입 N빵</label>

                            <input type="radio" class="btn-check" name="split-mode" id="split-mode-expense" value="expense" autocomplete="off">
                            <label class="btn btn-outline-primary" for="split-mode-expense"><i class="ti ti-receipt me-1"></i> 지출 N빵</label>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <button type="button" class="btn btn-primary w-100" id="split-copy">
                            <i class="ti ti-link me-1"></i> 링크 복사
                        </button>
                    </div>
                    <div class="col-6 col-md-3">
                        <button type="button" class="btn btn-outline-secondary w-100" id="split-reset">
                            <i class="ti ti-refresh me-1"></i> 초기화
                        </button>
                    </div>
                </div>

                <div class="row g-3">
                    {{-- ===== 좌측: 입력 ===== --}}
                    <div class="col-lg-7">
                        {{-- ===== 행사별 수입 N빵: 행사 선택 + 누가 받고 누가 냈는지 ===== --}}
                        <div class="split-event-only">
                            <div class="card card-sm mb-3">
                                <div class="card-body">
                                    <div class="fw-bold mb-2"><i class="ti ti-calendar-event me-1 text-green"></i> 행사 선택</div>
                                    <select class="form-select" id="split-event">
                                        <option value="">행사를 선택하세요</option>
                                        @foreach ($events as $ev)
                                            <option value="{{ $ev['id'] }}">{{ $ev['closed'] ? '' : '[종료 전] ' }}{{ $ev['label'] }}</option>
                                        @endforeach
                                    </select>
                                    <div class="small text-secondary mt-2">금액은 <b>행사별 매출</b> 화면과 같은 계산으로 불러와요. 결제 유형·페이백·비용은 그 화면에서 고쳐 주세요. <a href="#" id="split-event-link" class="d-none" target="_blank">행사별 매출 열기 <i class="ti ti-external-link"></i></a></div>
                                    <div class="alert alert-warning py-2 mt-2 mb-0 d-none" id="split-event-open-warn"><i class="ti ti-alert-triangle me-1"></i>아직 종료되지 않은 행사예요. 결제·페이백이 바뀔 수 있어요.</div>
                                </div>
                            </div>

                            <div class="card card-sm mb-3 d-none" id="split-flow-card">
                                <div class="card-body">
                                    <div class="fw-bold mb-1"><i class="ti ti-arrows-exchange me-1 text-blue"></i> 돈이 어디로 들어오고 나갔나요?</div>
                                    <div class="small text-secondary mb-2">받은 사람은 수입을 가지고 있고, 낸 사람은 자기 돈으로 먼저 낸 거라 돌려받아요.</div>
                                    <div class="split-flow-list" id="split-flow"></div>
                                </div>
                            </div>
                        </div>

                        {{-- 총액 --}}
                        <div class="card card-sm mb-3 split-not-event">
                            <div class="card-body">
                                <div class="fw-bold mb-2" id="split-total-title"></div>
                                <div class="input-group input-group-flat">
                                    <input type="text" inputmode="numeric" class="form-control split-money text-end" id="split-total" placeholder="0">
                                    <span class="input-group-text">원</span>
                                </div>
                                <div class="small mt-2" id="split-total-hint"></div>
                            </div>
                        </div>

                        {{-- 참여자 (모바일 고려: 표 대신 카드형 행) --}}
                        <div class="card card-sm">
                            <div class="card-body">
                                <div class="fw-bold mb-2"><i class="ti ti-users me-1 text-blue"></i> 참여자</div>

                                {{-- PC 전용 헤더 (모바일에선 각 입력칸 위에 라벨 표시) --}}
                                <div class="split-row-head d-none d-md-block">
                                    <div class="row g-2 small fw-bold text-center">
                                        <div class="split-col-name">이름</div>
                                        <div class="split-col-paid split-not-event" id="split-paid-th"></div>
                                        <div class="split-col-share">지분</div>
                                        <div class="split-col-holder split-income-only">보관</div>
                                        <div class="split-col-del">삭제</div>
                                    </div>
                                </div>

                                <div id="split-people"></div>

                                <button type="button" class="btn btn-outline-primary w-100 mt-1" id="split-add"><i class="ti ti-plus me-1"></i> 참여자 추가</button>
                                <div class="small mt-2" id="split-people-hint"></div>
                            </div>
                        </div>
                    </div>

                    {{-- ===== 우측: 결과 ===== --}}
                    <div class="col-lg-5">
                        <div class="card card-sm position-lg-sticky" style="top: 1rem;">
                            <div class="card-status-top bg-green"></div>
                            <div class="card-body">
                                <div class="fw-bold mb-3"><i class="ti ti-report-money me-1 text-green"></i> 정산 결과</div>
                                <div class="split-answer" id="split-answer" style="display:none;"></div>

                                <table class="table table-sm table-vcenter mb-3">
                                    <tbody id="split-summary"></tbody>
                                </table>

                                <div class="table-responsive">
                                    <table class="table table-sm table-vcenter table-bordered text-nowrap mb-0">
                                        <thead id="split-result-head"></thead>
                                        <tbody id="split-result"></tbody>
                                    </table>
                                </div>

                                <div class="mt-3" id="split-transfer-box" style="display:none;">
                                    <div class="fw-bold mb-2"><i class="ti ti-transfer me-1 text-blue"></i> 송금 안내</div>
                                    <ul class="list-unstyled mb-0" id="split-transfer"></ul>
                                </div>

                                <div class="alert alert-danger py-2 mt-3 mb-0" id="split-warn" style="display:none;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* 정산 방식 3개: PC 한 줄, 모바일은 "행사별 수입 N빵" 한 줄 + 나머지 2개 한 줄 */
    .split-modes{ display:grid; grid-template-columns:1.4fr 1fr 1fr; gap:.35rem; }
    .split-modes .btn{ min-height:42px; white-space:nowrap; }
    @media (max-width: 575.98px){
        .split-modes{ grid-template-columns:1fr 1fr; }
        .split-modes label[for="split-mode-event"]{ grid-column:1 / -1; }
        .split-modes .btn{ min-height:44px; }
    }

    /* 행사별 수입 N빵: 돈 흐름 줄 (항목 · 금액 · 누가) */
    .split-flow-list{ display:flex; flex-direction:column; gap:.4rem; }
    .split-flow-row{ display:grid; grid-template-columns:minmax(0, 1fr) auto 150px; align-items:center; gap:.5rem; padding:.45rem .6rem; border-radius:10px; background:#f8f9fa; border-left:4px solid #adb5bd; }
    .split-flow-row.is-in{ border-left-color:#2fb344; background:#ebfbee; }
    .split-flow-row.is-out{ border-left-color:#d63939; background:#fff5f5; }
    .split-flow-row.is-settled{ border-left-color:#adb5bd; background:#f1f3f5; }
    .split-flow-row.is-settled .split-flow-name, .split-flow-row.is-settled .split-flow-amt{ color:#adb5bd; text-decoration:line-through; }
    .split-flow-name{ font-weight:700; min-width:0; overflow-wrap:anywhere; }
    .split-flow-name small{ display:block; font-weight:600; color:#868e96; }
    .split-flow-amt{ font-weight:800; white-space:nowrap; text-align:right; font-variant-numeric:tabular-nums; }
    .split-flow-row .form-select{ min-height:40px; }
    .split-flow-head{ font-size:.75rem; font-weight:800; color:#868e96; margin-top:.35rem; }
    @media (max-width: 575.98px){
        .split-flow-row{ grid-template-columns:minmax(0, 1fr) auto; }
        .split-flow-row .form-select{ grid-column:1 / -1; min-height:44px; }
    }

    /* 결과 맨 위 송금 요약 (가장 중요한 답) */
    .split-answer{ border-radius:14px; padding:.85rem 1rem; background:linear-gradient(135deg,#2b8a3e,#37b24d); color:#fff; margin-bottom:1rem; }
    .split-answer small{ display:block; font-size:.8rem; font-weight:700; opacity:.9; }
    .split-answer .split-answer-line{ font-size:clamp(1.05rem, 4.5vw, 1.35rem); font-weight:900; line-height:1.4; }
    .split-answer .split-answer-line + .split-answer-line{ margin-top:.2rem; }

    /* 모바일: 참여자마다 카드 / PC(md 이상): 한 줄짜리 표 형태 */
    #split-people .split-row { border: 1px solid var(--tblr-border-color, #e6e7e9); border-radius: 6px; padding: .5rem; margin-bottom: .5rem; }
    @media (min-width: 768px) {
        #split-people .split-row { border: 0; border-bottom: 1px solid var(--tblr-border-color, #e6e7e9); border-radius: 0; padding: .4rem 0; margin-bottom: 0; }
        .split-row-head { border-bottom: 1px solid var(--tblr-border-color, #e6e7e9); padding-bottom: .4rem; }
        #split-app .split-col-name   { flex: 0 0 auto; width: 28%; }
        #split-app .split-col-paid   { flex: 0 0 auto; width: 34%; }
        #split-app .split-col-share  { flex: 0 0 auto; width: 14%; }
        #split-app .split-col-holder { flex: 0 0 auto; width: 12%; }
        #split-app .split-col-del    { flex: 0 0 auto; width: 12%; }
        /* 지출 모드: 보관 칸이 없으므로 나머지가 자리 채움 */
        #split-app.is-expense .split-col-name { width: 32%; }
        #split-app.is-expense .split-col-paid { width: 40%; }
        /* 행사별 수입 N빵: 이름 · 지분 · 삭제만 (낸 돈 · 보관은 위 "돈 흐름"에서 고른다) */
        #split-app.is-event .split-col-name  { width: 60%; }
        #split-app.is-event .split-col-share { width: 22%; }
        #split-app.is-event .split-col-del   { width: 18%; }
    }
</style>

<script>
$(function () {
    'use strict';

    /**
     * 수입 N빵: 총수입에서 각자 먼저 낸 지출을 돌려주고, 남은 순이익을 지분대로 나눈다.
     * 지출 N빵: 총지출을 지분대로 나눠 1인 부담액을 정하고, 이미 낸 금액과의 차액(더 낼 돈 / 돌려받을 돈)을 계산한다.
     */
    var MODE_TEXT = {
        event: {
            desc: '— 행사를 고르면 매출 · 수수료 · 페이백 · 행사 비용을 불러와, 누가 수입을 가지고 누가 먼저 냈는지에 맞춰 주고받을 돈을 계산합니다.',
            totalTitle: '',
            totalHint: '',
            paidTh: '',
            peopleHint: '지분은 비율입니다. 모두 1이면 순이익을 똑같이 나눕니다. 수입을 받은 사람 · 페이백과 비용을 낸 사람은 위 <b>돈 흐름</b>에서 고르세요.'
        },
        income: {
            desc: '— 각자 낸 지출을 먼저 돌려받고, 남은 순이익을 지분대로 나눕니다.',
            totalTitle: '<i class="ti ti-coin me-1 text-green"></i> 총수입',
            totalHint: '지출을 빼기 전, 실제로 들어온 돈 전체를 입력하세요.',
            paidTh: '내가 낸 지출',
            peopleHint: '지분은 비율입니다. 모두 1이면 똑같이 나누고, 2 : 1 이면 2배를 가져갑니다. 수입을 가지고 있는 사람을 <b>돈 보관</b>으로 선택하면 송금 안내가 나옵니다.'
        },
        expense: {
            desc: '— 총지출을 지분대로 나누고, 이미 낸 금액을 빼서 각자 더 낼 돈 / 돌려받을 돈을 계산합니다.',
            totalTitle: '<i class="ti ti-receipt me-1 text-red"></i> 총지출',
            totalHint: '전체 비용을 입력하세요. 비워두면 참여자들이 낸 금액의 합계를 총지출로 봅니다.',
            paidTh: '이미 낸 금액',
            peopleHint: '지분은 비율입니다. 모두 1이면 똑같이 부담하고, 2 : 1 이면 2배를 부담합니다. 아직 아무도 결제하지 않은 금액은 <b>결제처에 낼 금액</b>으로 안내됩니다.'
        }
    };

    var DEFAULT_STATE = {
        mode: 'event', // 처음 열면 행사별 수입 N빵
        total: '',
        holder: -1,
        // 행사별 수입 N빵: 행사 id · 실수입 받은 사람 · 페이백 보낸 사람 · 비용 항목별 낸 사람 (모두 참여자 순번)
        eventId: '',
        eventHolder: 0,
        platformHolders: {},
        paybackPayer: 0,
        costPayers: [],
        people: [
            { name: '김도한', paid: 0, share: 1 },
            { name: '김준우', paid: 0, share: 1 }
        ]
    };

    var $app = $('#split-app');
    var $people = $('#split-people');
    var currentMode = 'event';
    var rowSeq = 0; // 라디오/label id 를 고유하게 만들기 위한 증가값
    var MIN_PEOPLE = 2; // N빵 최소 인원

    var REVENUE_DATA_TPL = @json($revenueDataTpl);
    var REVENUE_TPL      = @json($revenueTpl);
    var EVENT_CLOSED     = @json(collect($events)->pluck('closed', 'id'));
    var PLATFORM_LABEL   = @json($platformLabels);
    var eventData        = null; // 불러온 행사 매출 데이터 (RevenueService::eventRevenue 결과)
    var eventSel         = { eventHolder: 0, platformHolders: {}, paybackPayer: 0, costPayers: [] };

    function num(v) { var n = parseFloat(String(v == null ? '' : v).replace(/,/g, '')); return isFinite(n) ? n : 0; }
    function fmt(v) { return (v === '' || v == null) ? '' : num(v).toLocaleString('ko-KR'); }
    function won(n) { return Math.round(n || 0).toLocaleString('ko-KR') + ' 원'; }
    function esc(v) { return $('<div>').text(v == null ? '' : v).html(); }
    function nameOf(p, i) { return p.name || ('참여자 ' + (i + 1)); }

    function rowHtml(p, idx) {
        var paidLabel = MODE_TEXT[currentMode].paidTh;
        return '' +
        '<div class="split-row">' +
            '<div class="row g-2 align-items-end align-items-md-center">' +
                '<div class="col-12 split-col-name">' +
                    '<label class="form-label small mb-1 d-md-none">이름</label>' +
                    '<input type="text" class="form-control split-name" placeholder="이름" value="' + esc(p.name) + '">' +
                '</div>' +
                '<div class="col-8 split-col-paid split-not-event">' +
                    '<label class="form-label small mb-1 d-md-none split-paid-label">' + paidLabel + '</label>' +
                    '<div class="input-group input-group-flat">' +
                        '<input type="text" inputmode="numeric" class="form-control split-money split-paid text-end" placeholder="0" value="' + fmt(p.paid) + '">' +
                        '<span class="input-group-text">원</span>' +
                    '</div>' +
                '</div>' +
                '<div class="col-4 split-col-share split-share-col">' +
                    '<label class="form-label small mb-1 d-md-none">지분</label>' +
                    '<input type="number" inputmode="decimal" min="0" step="0.5" class="form-control split-share text-center" value="' + (p.share != null ? p.share : 1) + '">' +
                '</div>' +
                '<div class="col-6 split-col-holder split-income-only">' +
                    '<input type="radio" class="btn-check split-holder" name="split-holder" id="split-holder-' + idx + '" value="' + idx + '" autocomplete="off">' +
                    '<label class="btn btn-outline-blue w-100 split-holder-label" for="split-holder-' + idx + '" title="돈 보관"><i class="ti ti-wallet"></i><span class="ms-1 d-md-none">돈 보관</span></label>' +
                '</div>' +
                '<div class="col-6 split-col-del split-del-col">' +
                    '<button type="button" class="btn btn-outline-danger w-100 split-del" title="삭제"><i class="ti ti-trash"></i><span class="ms-1 d-md-none">삭제</span></button>' +
                '</div>' +
            '</div>' +
        '</div>';
    }

    function collect() {
        var people = [];
        var holder = -1;
        $people.find('.split-row').each(function (i) {
            people.push({
                name: $(this).find('.split-name').val() || '',
                paid: num($(this).find('.split-paid').val()),
                share: num($(this).find('.split-share').val())
            });
            if ($(this).find('.split-holder').is(':checked')) { holder = i; }
        });
        var rawTotal = $('#split-total').val();
        readEventSel();
        return {
            mode:         currentMode,
            total:        rawTotal === '' ? '' : num(rawTotal),
            holder:       holder,
            people:       people,
            eventId:      $('#split-event').val() || '',
            eventHolder:  eventSel.eventHolder,
            platformHolders: $.extend({}, eventSel.platformHolders),
            paybackPayer: eventSel.paybackPayer,
            costPayers:   eventSel.costPayers.slice(),
        };
    }

    function applyModeText() {
        var t = MODE_TEXT[currentMode];
        $('#split-desc').text(t.desc);
        $('#split-total-title').html(t.totalTitle);
        $('#split-total-hint').text(t.totalHint);
        $('#split-paid-th').text(t.paidTh);
        $people.find('.split-paid-label').text(t.paidTh);
        $('#split-people-hint').html(t.peopleHint);
        var isEvent = currentMode === 'event';
        $app.find('.split-income-only').toggle(currentMode === 'income');
        $app.find('.split-event-only').toggle(isEvent);
        $app.find('.split-not-event').toggle(!isEvent);
        $app.toggleClass('is-expense', currentMode === 'expense');
        $app.toggleClass('is-event', isEvent);
        // 모바일: 지출 모드는 '돈 보관' 이 없어 삭제 버튼을 한 줄 꽉 차게, 행사별은 지분 · 삭제를 반반.
        $people.find('.split-del-col').toggleClass('col-6', currentMode !== 'expense').toggleClass('col-12', currentMode === 'expense');
        $people.find('.split-share-col').toggleClass('col-6', isEvent).toggleClass('col-4', !isEvent);
        $('#split-transfer-box').toggle(false);
    }

    function render(state) {
        currentMode = ['expense', 'event'].indexOf(state.mode) !== -1 ? state.mode : 'income';
        $('#split-mode-' + currentMode).prop('checked', true);
        // 이전 버전 호환: revenue/expense 키
        var total = state.total != null ? state.total : (state.revenue != null ? state.revenue : '');
        $('#split-total').val(fmt(total));
        $people.empty();
        (state.people || []).forEach(function (p) {
            $people.append(rowHtml({ name: p.name, paid: p.paid != null ? p.paid : p.expense, share: p.share }, rowSeq++));
        });
        reindexHolder(state.holder);
        eventSel = {
            eventHolder:  state.eventHolder != null ? state.eventHolder : 0,
            platformHolders: $.extend({}, state.platformHolders),
            paybackPayer: state.paybackPayer != null ? state.paybackPayer : 0,
            costPayers:   Array.isArray(state.costPayers) ? state.costPayers.slice() : [],
        };
        $('#split-event').val(state.eventId || '');
        applyModeText();
        loadEvent();
    }

    // 행 추가/삭제 후 라디오 value 를 행 순서에 맞게 재정렬한다.
    function reindexHolder(checkedIdx) {
        $people.find('.split-row').each(function (i) {
            var $r = $(this).find('.split-holder').val(i);
            if (checkedIdx != null) { $r.prop('checked', i === checkedIdx); }
            $r.data('was', $r.is(':checked'));
        });
    }

    function syncUrl(state) {
        var params = new URLSearchParams(window.location.search);
        params.set('d', JSON.stringify(state));
        params.delete('eventId'); // 행사는 d 안에 들어가므로 중복 파라미터는 지운다
        history.replaceState(null, '', window.location.pathname + '?' + params.toString());
    }

    // 금액을 지분 비율로 나눈다. 원 단위 반올림 오차는 마지막 사람에게 몰아 합계를 정확히 맞춘다.
    function distribute(amount, people) {
        var totalShare = people.reduce(function (s, p) { return s + p.share; }, 0);
        var parts = [];
        var acc = 0;
        people.forEach(function (p, i) {
            var part;
            if (i === people.length - 1) {
                part = amount - acc;
            } else {
                part = totalShare > 0 ? Math.round(amount * p.share / totalShare) : 0;
                acc += part;
            }
            parts.push(part);
        });
        return parts;
    }

    function summaryRow(label, value, cls) {
        return '<tr class="' + (cls || '') + '"><td>' + label + '</td><td class="text-end">' + value + '</td></tr>';
    }

    function recalc() {
        // N빵이므로 최소 2명 유지: 2명 이하이면 삭제 버튼 비활성화.
        $people.find('.split-del').prop('disabled', $people.find('.split-row').length <= MIN_PEOPLE);

        var state = collect();
        var people = state.people;
        var totalShare = people.reduce(function (s, p) { return s + p.share; }, 0);
        var sumPaid = people.reduce(function (s, p) { return s + p.paid; }, 0);
        var warn = [];

        $('#split-answer').hide();
        if (currentMode === 'event') {
            recalcEvent(state, people, warn);
        } else if (currentMode === 'income') {
            recalcIncome(state, people, sumPaid, warn);
        } else {
            recalcExpense(state, people, sumPaid, warn);
        }

        if (!people.length) {
            $('#split-result').html('<tr><td colspan="4" class="text-center py-3">참여자를 추가하세요.</td></tr>');
        }
        if (people.length && totalShare <= 0) { warn.push('지분 합계가 0입니다. 지분을 입력하세요.'); }
        $('#split-warn').html(warn.join('<br>')).toggle(warn.length > 0);

        syncUrl(state);
    }

    function recalcIncome(state, people, sumPaid, warn) {
        var revenue = num(state.total);
        var profit = revenue - sumPaid;
        var shares = distribute(profit, people);

        $('#split-summary').html(
            summaryRow('총수입', won(revenue)) +
            summaryRow('(-) 지출 합계', '<span class="text-red">- ' + won(sumPaid) + '</span>') +
            summaryRow('순이익', '<span class="' + (profit < 0 ? 'text-red' : 'text-green') + '">' + won(profit) + '</span>', 'fw-bold border-top')
        );
        $('#split-result-head').html('<tr><th class="text-center">이름</th><th class="text-center">지출 환급</th><th class="text-center">이익 몫</th><th class="text-center">받을 금액</th></tr>');

        var html = '';
        people.forEach(function (p, i) {
            html += '' +
            '<tr>' +
                '<td class="text-center fw-bold">' + esc(nameOf(p, i)) + '</td>' +
                '<td class="text-end">' + won(p.paid) + '</td>' +
                '<td class="text-end ' + (shares[i] < 0 ? 'text-red' : '') + '">' + won(shares[i]) + '</td>' +
                '<td class="text-end fw-bold text-green">' + won(p.paid + shares[i]) + '</td>' +
            '</tr>';
        });
        $('#split-result').html(html);

        // 송금 안내: 보관자가 나머지 사람에게 각자 받을 금액을 보낸다.
        if (state.holder >= 0 && people[state.holder]) {
            var holderName = esc(nameOf(people[state.holder], state.holder));
            var items = '';
            people.forEach(function (p, i) {
                if (i === state.holder) { return; }
                var amount = p.paid + shares[i];
                var who = esc(nameOf(p, i));
                if (amount >= 0) {
                    items += '<li class="mb-1"><b>' + holderName + '</b> → <b>' + who + '</b> : <b class="text-blue">' + won(amount) + '</b></li>';
                } else {
                    items += '<li class="mb-1"><b>' + who + '</b> → <b>' + holderName + '</b> : <b class="text-red">' + won(-amount) + '</b></li>';
                }
            });
            var keep = people[state.holder].paid + shares[state.holder];
            items += '<li class="mt-2 pt-2 border-top"><b>' + holderName + '</b> 최종 보유 : <b class="text-green">' + won(keep) + '</b></li>';
            $('#split-transfer').html(items);
            $('#split-transfer-box').show();
        } else {
            $('#split-transfer-box').hide();
        }

        if (profit < 0) { warn.push('지출이 수입보다 많습니다. 적자 ' + won(-profit) + '을 지분대로 나눠 부담합니다.'); }
    }

    function recalcExpense(state, people, sumPaid, warn) {
        // 총지출을 비워두면 낸 금액 합계를 총지출로 본다.
        var total = state.total === '' ? sumPaid : num(state.total);
        var unpaid = total - sumPaid; // 아직 결제처에 안 낸 금액
        var owes = distribute(total, people);

        $('#split-summary').html(
            summaryRow('총지출', won(total)) +
            summaryRow('이미 낸 금액 합계', won(sumPaid)) +
            summaryRow('아직 결제 안 된 금액', '<span class="' + (unpaid > 0 ? 'text-red' : '') + '">' + won(Math.max(unpaid, 0)) + '</span>', 'fw-bold border-top')
        );
        $('#split-result-head').html('<tr><th class="text-center">이름</th><th class="text-center">내 부담액</th><th class="text-center">이미 낸 금액</th><th class="text-center">정산</th></tr>');

        // balance > 0 : 더 내야 함, balance < 0 : 돌려받아야 함
        var balances = [];
        var html = '';
        people.forEach(function (p, i) {
            var bal = owes[i] - p.paid;
            balances.push(bal);
            var settle;
            if (bal > 0) {
                settle = '<span class="text-red fw-bold">' + won(bal) + ' 더 내기</span>';
            } else if (bal < 0) {
                settle = '<span class="text-green fw-bold">' + won(-bal) + ' 돌려받기</span>';
            } else {
                settle = '<span class="fw-bold">정산 완료</span>';
            }
            html += '' +
            '<tr>' +
                '<td class="text-center fw-bold">' + esc(nameOf(p, i)) + '</td>' +
                '<td class="text-end">' + won(owes[i]) + '</td>' +
                '<td class="text-end">' + won(p.paid) + '</td>' +
                '<td class="text-end">' + settle + '</td>' +
            '</tr>';
        });
        $('#split-result').html(html);

        // 송금 안내: 더 낼 사람이 먼저 많이 낸 사람에게 보내고, 남는 금액은 결제처에 낸다.
        var debtors = [], creditors = [];
        balances.forEach(function (b, i) {
            if (b > 0) { debtors.push({ i: i, amt: b }); }
            if (b < 0) { creditors.push({ i: i, amt: -b }); }
        });
        debtors.sort(function (a, b) { return b.amt - a.amt; });
        creditors.sort(function (a, b) { return b.amt - a.amt; });

        var items = '';
        var ci = 0;
        debtors.forEach(function (d) {
            while (d.amt > 0 && ci < creditors.length) {
                var c = creditors[ci];
                var amt = Math.min(d.amt, c.amt);
                items += '<li class="mb-1"><b>' + esc(nameOf(people[d.i], d.i)) + '</b> → <b>' + esc(nameOf(people[c.i], c.i)) + '</b> : <b class="text-blue">' + won(amt) + '</b></li>';
                d.amt -= amt;
                c.amt -= amt;
                if (c.amt <= 0) { ci++; }
            }
            if (d.amt > 0) {
                items += '<li class="mb-1"><b>' + esc(nameOf(people[d.i], d.i)) + '</b> → <b>결제처</b> : <b class="text-red">' + won(d.amt) + '</b></li>';
            }
        });
        $('#split-transfer').html(items);
        $('#split-transfer-box').toggle(items !== '');

        if (unpaid < 0) { warn.push('이미 낸 금액 합계가 총지출보다 ' + won(-unpaid) + ' 많습니다. 총지출을 확인하세요.'); }
    }

    /* ================= 행사별 수입 N빵 =================
     * 금액은 행사별 매출(RevenueService::eventRevenue)과 같은 데이터를 불러와 쓴다. (여기서 다시 계산하지 않음)
     *  - 실수입 = 매출 - 플랫폼 수수료 → "받은 사람"이 가지고 있다.
     *  - 페이백 · 행사 비용 → "낸 사람"이 자기 돈으로 먼저 냈다. (노쇼 미지급 페이백은 이미 빠져 있음)
     *  - 순이익 = 실수입 - 페이백 - 행사 비용 을 지분대로 나눈다.
     *  - 각자 정산 = 이익 몫 + 먼저 낸 돈 - 가지고 있는 수입  (+ 면 받을 돈, - 면 보낼 돈. 합계는 항상 0)
     */
    // allowNone: 나간 돈(페이백 · 비용)은 "이미 정산함"(-1)을 고를 수 있다.
    var SETTLED = -1;
    function personOptions(selected, allowNone, noneLabel) {
        var html = allowNone ? '<option value="' + SETTLED + '"' + (selected === SETTLED ? ' selected' : '') + '>' + (noneLabel || '✓ 이미 정산함 (계산에서 뺌)') + '</option>' : '';
        collect().people.forEach(function (p, i) {
            html += '<option value="' + i + '"' + (i === selected ? ' selected' : '') + '>' + esc(nameOf(p, i)) + '</option>';
        });
        return html;
    }
    function clampIdx(v, allowNone) {
        var n = $people.find('.split-row').length;
        v = parseInt(v, 10);
        if (allowNone && v === SETTLED) { return SETTLED; }
        return (isFinite(v) && v >= 0 && v < n) ? v : 0;
    }
    // 행사 비용 항목의 낸 사람. 아직 고른 적 없으면 기본은 "이미 정산함" (대부분 행사 당일 따로 나눠 정산하므로)
    function costPayerOf(list, i) {
        return (list && list[i] != null) ? clampIdx(list[i], true) : SETTLED;
    }
    function readEventSel() {
        var $f = $('#split-flow');
        if (!$f.children().length) { return; }
        // 플랫폼별 실수입 받은 사람. eventHolder 는 첫 플랫폼 값(플랫폼 구분이 없던 예전 링크 호환용 기본값)
        var holders = {};
        $f.find('[data-role="holder"]').each(function () { holders[$(this).data('platform')] = clampIdx($(this).val(), true); });
        eventSel.platformHolders = holders;
        eventSel.eventHolder     = clampIdx($f.find('[data-role="holder"]').first().val());
        eventSel.paybackPayer = clampIdx($f.find('[data-role="payback"]').val(), true);
        eventSel.costPayers   = $f.find('[data-role="cost"]').map(function () { return clampIdx($(this).val(), true); }).get();
    }

    // 플랫폼(문토·프립 등)별 입금액. 플랫폼마다 정산이 따로 들어와 받은 사람이 다를 수 있다. 값의 원본은 행사별 매출의 by_platform.
    function platformIncomes() {
        var list = [];
        var bp   = (eventData && eventData.by_platform) || {};
        Object.keys(bp).forEach(function (id) {
            var gross = 0, fee = 0, people = 0;
            Object.keys(bp[id] || {}).forEach(function (g) { var b = bp[id][g] || {}; gross += b.gross || 0; fee += b.platform_fee || 0; people += b.people || 0; });
            if (people > 0) { list.push({ id: id, label: PLATFORM_LABEL[id] || id || '기타', gross: gross, fee: fee, net: gross - fee }); }
        });
        return list;
    }
    function platformHolderOf(id) {
        var v = (eventSel.platformHolders || {})[id];
        return v != null ? clampIdx(v, true) : clampIdx(eventSel.eventHolder);
    }

    function flowRow(cls, name, sub, amount, role, selected, label, platform) {
        var allowNone = cls === 'is-out' || platform != null; // 나간 돈은 "이미 정산함", 플랫폼 입금은 "아직 입금 안 됨"
        var sel       = clampIdx(selected, allowNone);
        return '<div class="split-flow-row ' + cls + (sel === SETTLED ? ' is-settled' : '') + '">'
            + '<div class="split-flow-name">' + name + (sub ? '<small>' + sub + '</small>' : '') + '</div>'
            + '<div class="split-flow-amt">' + amount + '</div>'
            + '<select class="form-select" data-role="' + role + '"' + (platform != null ? ' data-platform="' + esc(platform) + '"' : '') + ' aria-label="' + esc(label) + '">' + personOptions(sel, allowNone, platform != null ? '⏳ 아직 입금 안 됨 (계산에서 뺌)' : null) + '</select>'
            + '</div>';
    }

    function renderFlow() {
        if (!eventData) { $('#split-flow-card').addClass('d-none'); $('#split-flow').empty(); return; }
        var t  = eventData.totals || {};
        var pb = (eventData.people || []).filter(function (p) { return p.payback > 0; });
        var pbUndone = pb.filter(function (p) { return !p.payback_done; }).length;
        var html = '<div class="split-flow-head">들어온 돈 · 받은 사람 <span class="fw-normal">(플랫폼마다 따로 입금돼요. 아직 안 들어온 곳은 "아직 입금 안 됨"을 고르면 빠져요)</span></div>';
        platformIncomes().forEach(function (pf) {
            html += flowRow('is-in', esc(pf.label) + ' 입금', '매출 ' + won(pf.gross) + ' - 수수료 ' + won(pf.fee), '+' + won(pf.net), 'holder', platformHolderOf(pf.id), pf.label + ' 입금 받은 사람', pf.id);
        });
        html += '<div class="split-flow-head">나간 돈 · 낸 사람 <span class="fw-normal">(이미 둘이 나눠 정산한 건 "이미 정산함"을 고르면 계산에서 빠져요)</span></div>';
        if (t.payback > 0) {
            html += flowRow('is-out', '페이백', pb.length + '명' + (pbUndone ? ' · 아직 입금 안 함 ' + pbUndone + '명 (포함해서 계산)' : ''), '-' + won(t.payback), 'payback', eventSel.paybackPayer, '페이백 보낸 사람');
        }
        (eventData.costs || []).forEach(function (c, i) {
            html += flowRow('is-out', esc(c.name), '행사 비용', '-' + won(c.amount), 'cost', costPayerOf(eventSel.costPayers, i), c.name + ' 낸 사람');
        });
        if (!(t.payback > 0) && !(eventData.costs || []).length) {
            html += '<div class="small text-secondary px-1">페이백과 행사 비용이 없어요.</div>';
        }
        $('#split-flow').html(html);
        $('#split-flow-card').removeClass('d-none');
    }

    function loadEvent() {
        if (currentMode !== 'event') { recalc(); return; }
        var id = $('#split-event').val();
        $('#split-event-link').toggleClass('d-none', !id).attr('href', id ? REVENUE_TPL.replace('__ID__', id) : '#');
        $('#split-event-open-warn').toggleClass('d-none', !id || !!EVENT_CLOSED[id]);
        if (!id) { eventData = null; renderFlow(); recalc(); return; }
        $.getJSON(REVENUE_DATA_TPL.replace('__ID__', id)).done(function (res) {
            eventData = res;
            renderFlow();
            recalc();
        }).fail(function () {
            eventData = null;
            renderFlow();
            recalc();
            salert({ text: '행사 매출을 불러오지 못했어요.', cancel: false });
        });
    }

    function recalcEvent(state, people, warn) {
        if (!eventData) {
            $('#split-summary').html('');
            $('#split-result-head').html('');
            $('#split-result').html('<tr><td class="text-center py-3">위에서 행사를 선택하세요.</td></tr>');
            return;
        }
        var t       = eventData.totals || {};
        var costs   = eventData.costs || [];
        // "이미 정산함"(-1)으로 고른 나간 돈은 이번 정산에서 통째로 뺀다. (순이익에서도, 낸 사람 환급에서도)
        var paybackOn = clampIdx(state.paybackPayer, true) !== SETTLED;
        var costOn    = costs.map(function (c, i) { return costPayerOf(state.costPayers, i) !== SETTLED; });
        var costSum   = costs.reduce(function (s, c, i) { return s + (costOn[i] ? (c.amount || 0) : 0); }, 0);
        var settled   = (paybackOn ? 0 : (t.payback || 0)) + costs.reduce(function (s, c, i) { return s + (costOn[i] ? 0 : (c.amount || 0)); }, 0);
        var pfs       = platformIncomes();
        // 아직 입금 안 된 플랫폼(-1)은 이번 정산에서 뺀다. 들어온 플랫폼 입금액만 순이익에 넣는다.
        var pfIn      = pfs.filter(function (pf) { return platformHolderOf(pf.id) !== SETTLED; });
        var pending   = pfs.reduce(function (s, pf) { return s + (platformHolderOf(pf.id) === SETTLED ? pf.net : 0); }, 0);
        var income    = pfs.length ? pfIn.reduce(function (s, pf) { return s + pf.net; }, 0) : (t.gross || 0) - (t.platform_fee || 0); // 입금된 돈(매출 - 수수료). 페이백은 아래에서 따로 뺀다.
        var payback   = paybackOn ? (t.payback || 0) : 0;
        var profit    = income - payback - costSum;
        var shares  = distribute(profit, people);

        // 사람별: 먼저 낸 돈(페이백 · 비용) / 가지고 있는 수입
        var paidOut  = people.map(function () { return 0; });
        var received = people.map(function () { return 0; });
        if (people.length) {
            if (pfs.length) { pfIn.forEach(function (pf) { received[platformHolderOf(pf.id)] += pf.net; }); }
            else { received[clampIdx(state.eventHolder)] += income; }
            if (paybackOn) { paidOut[clampIdx(state.paybackPayer)] += payback; }
            costs.forEach(function (c, i) { if (costOn[i]) { paidOut[costPayerOf(state.costPayers, i)] += c.amount || 0; } });
        }

        $('#split-summary').html(
            summaryRow('매출', won(t.gross)) +
            summaryRow('(-) 플랫폼 수수료', '<span class="text-red">- ' + won(t.platform_fee) + '</span>') +
            (pending > 0 ? summaryRow('<span class="text-secondary">(-) 아직 입금 안 된 플랫폼</span>', '<span class="text-secondary">- ' + won(pending) + '</span>') : '') +
            summaryRow('입금된 실수입', won(income), 'fw-bold border-top') +
            summaryRow('(-) 페이백', '<span class="text-red">- ' + won(payback) + '</span>') +
            summaryRow('(-) 행사 비용', '<span class="text-red">- ' + won(costSum) + '</span>') +
            (settled > 0 ? summaryRow('<span class="text-secondary">이미 정산해서 뺀 돈</span>', '<span class="text-secondary">' + won(settled) + '</span>') : '') +
            summaryRow('순이익', '<span class="' + (profit < 0 ? 'text-red' : 'text-green') + '">' + won(profit) + '</span>', 'fw-bold border-top')
        );
        $('#split-result-head').html('<tr><th class="text-center">이름</th><th class="text-center">이익 몫</th><th class="text-center">먼저 낸 돈</th><th class="text-center">가진 수입</th><th class="text-center">정산</th></tr>');

        var balances = [];
        var html = '';
        people.forEach(function (p, i) {
            var bal = shares[i] + paidOut[i] - received[i];
            balances.push(bal);
            var settle = bal > 0
                ? '<span class="text-green fw-bold">' + won(bal) + ' 받기</span>'
                : (bal < 0 ? '<span class="text-red fw-bold">' + won(-bal) + ' 보내기</span>' : '<span class="fw-bold">없음</span>');
            html += '<tr>'
                + '<td class="text-center fw-bold">' + esc(nameOf(p, i)) + '</td>'
                + '<td class="text-end ' + (shares[i] < 0 ? 'text-red' : '') + '">' + won(shares[i]) + '</td>'
                + '<td class="text-end">' + won(paidOut[i]) + '</td>'
                + '<td class="text-end">' + won(received[i]) + '</td>'
                + '<td class="text-end">' + settle + '</td>'
                + '</tr>';
        });
        $('#split-result').html(html);

        // 맨 위 답: 누가 누구에게 얼마 (보낼 사람 → 받을 사람, 큰 금액부터 짝짓기)
        var senders = [], takers = [];
        balances.forEach(function (b, i) {
            if (b < 0) { senders.push({ i: i, amt: -b }); }
            if (b > 0) { takers.push({ i: i, amt: b }); }
        });
        senders.sort(function (a, b) { return b.amt - a.amt; });
        takers.sort(function (a, b) { return b.amt - a.amt; });
        var lines = '';
        var ti = 0;
        senders.forEach(function (snd) {
            while (snd.amt > 0 && ti < takers.length) {
                var tk  = takers[ti];
                var amt = Math.min(snd.amt, tk.amt);
                lines += '<div class="split-answer-line">' + esc(nameOf(people[snd.i], snd.i)) + ' → ' + esc(nameOf(people[tk.i], tk.i)) + ' ' + won(amt) + '</div>';
                snd.amt -= amt;
                tk.amt  -= amt;
                if (tk.amt <= 0) { ti++; }
            }
        });
        $('#split-answer').html('<small>' + esc(eventData.event_title || $('#split-event option:selected').text()) + ' 정산</small>'
            + (lines || '<div class="split-answer-line">주고받을 돈이 없어요</div>')).show();

        if ((t.missing_price || 0) + (t.missing_transfer || 0) > 0) {
            warn.push('참가비나 이체 금액이 비어 0원으로 계산한 신청자가 ' + ((t.missing_price || 0) + (t.missing_transfer || 0)) + '명 있어요. 행사별 매출에서 확인하세요.');
        }
        if (profit < 0) { warn.push('적자 ' + won(-profit) + '을 지분대로 나눠 부담합니다.'); }
    }

    $('#split-event').on('change', function () {
        eventSel.costPayers = []; // 행사가 바뀌면 비용 항목이 달라지므로 낸 사람 선택을 초기화
        loadEvent();
    });
    $app.on('change', '#split-flow select', function () { readEventSel(); renderFlow(); recalc(); });
    // 이름을 바꾸면 돈 흐름 셀렉트의 이름도 다시 그린다.
    $app.on('input', '.split-name', function () { if (currentMode === 'event') { readEventSel(); renderFlow(); } });

    // 금액 입력: 천 단위 콤마 자동 (커서 위치 보정)
    $app.on('input', '.split-money', function () {
        var el = this;
        var raw = el.value;
        var digits = raw.replace(/[^\d]/g, '');
        if (digits === '') { el.value = ''; return; }
        var caret = el.selectionStart || 0;
        var digitsLeft = raw.slice(0, caret).replace(/[^\d]/g, '').length;
        var formatted = parseInt(digits, 10).toLocaleString('ko-KR');
        el.value = formatted;
        var pos = 0, seen = 0;
        while (pos < formatted.length && seen < digitsLeft) {
            if (/\d/.test(formatted[pos])) { seen++; }
            pos++;
        }
        try { el.setSelectionRange(pos, pos); } catch (e) {}
    });

    $app.on('input change', '#split-total, #split-people input:not(.split-holder)', recalc);

    // 돈 보관: 이미 선택된 걸 다시 누르면 해제된다.
    $app.on('click', '.split-holder', function () {
        if ($(this).data('was')) { this.checked = false; }
        var self = this;
        $people.find('.split-holder').each(function () { $(this).data('was', this === self && self.checked); });
        recalc();
    });

    // 링크 복사: 현재 입력값이 담긴 URL 을 클립보드에 복사한다.
    $('#split-copy').on('click', function () {
        recalc();
        var url = window.location.href;
        function done() { salert({ text: '현재 계산 링크가 복사되었습니다.', cancel: false }); }
        function fallback() {
            var $t = $('<textarea readonly>').val(url).css({ position: 'fixed', top: 0, left: 0, opacity: 0 }).appendTo('body');
            $t[0].select();
            $t[0].setSelectionRange(0, url.length);
            var ok = false;
            try { ok = document.execCommand('copy'); } catch (e) {}
            $t.remove();
            if (ok) { done(); } else { window.prompt('아래 링크를 복사하세요.', url); }
        }
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(url).then(done, fallback);
        } else {
            fallback();
        }
    });

    $app.find('input[name="split-mode"]').on('change', function () {
        if (!this.checked) { return; }
        currentMode = this.value;
        applyModeText();
        if (currentMode === 'event') { loadEvent(); } else { recalc(); }
    });

    $('#split-add').on('click', function () {
        var checked = collect().holder;
        $people.append(rowHtml({ name: '', paid: 0, share: 1 }, rowSeq++));
        reindexHolder(checked);
        applyModeText();
        if (currentMode === 'event') { readEventSel(); renderFlow(); }
        recalc();
    });

    $app.on('click', '.split-del', function () {
        if ($people.find('.split-row').length <= MIN_PEOPLE) { return; }
        var removeIdx = $people.find('.split-row').index($(this).closest('.split-row'));
        var checked = collect().holder;
        $(this).closest('.split-row').remove();
        // 보관자 인덱스 보정
        var next = checked === removeIdx ? -1 : (checked > removeIdx ? checked - 1 : checked);
        reindexHolder(next);
        // 행사별 수입 N빵: 지운 사람 뒤 순번을 하나씩 당기고, 지운 사람이 고른 항목은 첫 번째 사람으로 돌린다.
        if (currentMode === 'event') {
            var shift = function (v) { return v === removeIdx ? 0 : (v > removeIdx ? v - 1 : v); };
            eventSel.eventHolder  = shift(eventSel.eventHolder);
            Object.keys(eventSel.platformHolders).forEach(function (k) { eventSel.platformHolders[k] = shift(eventSel.platformHolders[k]); });
            eventSel.paybackPayer = shift(eventSel.paybackPayer);
            eventSel.costPayers   = eventSel.costPayers.map(shift);
            renderFlow();
        }
        recalc();
    });

    $('#split-reset').on('click', function () {
        var s = JSON.parse(JSON.stringify(DEFAULT_STATE));
        s.mode    = currentMode; // 현재 모드는 유지
        s.eventId = $('#split-event').val() || ''; // 고른 행사도 유지
        render(s);
    });

    // 시작: 쿼리파라미터(d)로 복원
    var initial = null;
    try { initial = JSON.parse(new URLSearchParams(window.location.search).get('d') || 'null'); } catch (e) { initial = null; }
    if (!initial || !Array.isArray(initial.people)) { initial = JSON.parse(JSON.stringify(DEFAULT_STATE)); }
    // 행사 화면의 [N빵 정산] 버튼: ?eventId=12 로 들어오면 그 행사로 "행사별 수입 N빵"을 연다.
    var qEventId = new URLSearchParams(window.location.search).get('eventId');
    if (qEventId && /^\d+$/.test(qEventId)) {
        if (String(initial.eventId) !== qEventId) { initial.costPayers = []; }
        initial.mode    = 'event';
        initial.eventId = qEventId;
    }
    // URL 로 2명 미만이 들어와도 최소 인원까지 채운다.
    while (initial.people.length < MIN_PEOPLE) { initial.people.push({ name: '', paid: 0, share: 1 }); }
    render(initial);
});
</script>
@endsection
