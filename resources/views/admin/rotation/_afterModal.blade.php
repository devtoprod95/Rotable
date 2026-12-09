{{--
    재사용 "애프터 결과" 모달. (1:1 소개팅 전용)
    - 서로 선택한 쌍(번호 교환 대상) / 한쪽만 선택 / 아직 선택하지 않은 회원을 보여준다.
    - 마감 전에도 현재까지의 선택 기준으로 조회된다. (마감은 로테이션 진행 화면의 [애프터 마감] 버튼)
    - 사용법(JS): AfterModal.open(eventId, eventLabel)
--}}
@php
    $afterUrlTemplate = route('admin.rotation.event.afters.list', ['id' => '__ID__']);
@endphp

<style>
    .af-section{ margin-bottom:1rem; }
    .af-title{ font-weight:800; margin-bottom:.4rem; display:flex; align-items:center; gap:.4rem; }
    .af-list{ display:grid; grid-template-columns:1fr; gap:.5rem; }
    @media (min-width: 992px){ .af-list{ grid-template-columns:1fr 1fr; } }
    .af-card{ border:1px solid #e9ecf1; border-radius:12px; background:#fff; padding:.6rem .75rem; }
    .af-card.is-pair{ border-color:#f5b5c8; background:#fff8fb; }
    .af-row{ display:flex; align-items:flex-start; gap:.5rem; }
    .af-row + .af-row{ margin-top:.45rem; padding-top:.45rem; border-top:1px dashed #e9ecf1; }
    .af-ticket{ flex:0 0 auto; min-width:2.2rem; height:2.2rem; border-radius:10px; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:800; padding:0 .3rem; }
    .af-ticket.is-m{ background:#206bc4; } .af-ticket.is-f{ background:#d6336c; }
    .af-who{ min-width:0; flex:1 1 auto; }
    .af-name{ font-weight:700; overflow-wrap:anywhere; line-height:1.3; }
    .af-spec{ font-size:.8rem; color:#495057; overflow-wrap:anywhere; }
    .af-phone{ font-size:.82rem; color:#495057; font-variant-numeric:tabular-nums; }
    .af-phone a{ color:inherit; text-decoration:none; }
    .af-arrow{ text-align:center; color:#d6336c; line-height:1; margin:.15rem 0; }
    .af-empty{ text-align:center; color:#868e96; padding:1rem 0; }
</style>

<div class="modal fade" id="afterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-3 px-4 align-items-start">
                <div>
                    <h5 class="modal-title mb-0">애프터 결과</h5>
                    <small class="text-muted" id="after-eventLabel"></small>
                </div>
                <button type="button" class="btn-close mt-1" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="d-flex align-items-center mb-3 flex-wrap gap-1">
                    <span id="after-status" class="badge"></span>
                    <span id="after-progress" class="badge bg-secondary-lt"></span>
                    <button type="button" class="btn btn-outline-secondary btn-sm ms-auto" onclick="AfterModal.refresh()">
                        <i class="ti ti-refresh me-1"></i> 새로고침
                    </button>
                </div>

                <div id="after-body" aria-live="polite"></div>
            </div>
        </div>
    </div>
</div>

<script>
    window.AfterModal = (function(){
        var urlTemplate = @json($afterUrlTemplate);

        var currentEventId = null;
        var modalEl = null;
        var bsModal = null;

        function esc(v){ return $('<div>').text(v == null ? '' : v).html(); }
        function label(m){ return esc(m.label || (m.name ? m.name + '호' : '-')); }
        function spec(m){
            var p = [];
            if(m.birth_year){ p.push(String(m.birth_year).slice(-2) + '년생'); }
            if(m.job){ p.push(esc(m.job)); }
            if(m.height){ p.push(m.height + 'cm'); }
            if(m.region){ p.push(esc(m.region)); }
            return p.join(' · ');
        }
        function phone(m){
            var raw = String(m.phone || '').replace(/\D+/g, '');
            if(!raw){ return ''; }
            var shown = raw.length === 11 ? raw.replace(/(\d{3})(\d{4})(\d{4})/, '$1-$2-$3') : raw;
            return '<div class="af-phone"><i class="ti ti-phone me-1"></i><a href="tel:' + raw + '">' + esc(shown) + '</a></div>';
        }
        function person(m){
            var s = spec(m);
            return '<div class="af-row">'
                 +   '<div class="af-ticket ' + (m.gender === 'F' ? 'is-f' : 'is-m') + '">' + esc(m.name || '-') + '</div>'
                 +   '<div class="af-who"><div class="af-name">' + label(m) + '</div>'
                 +     (s ? '<div class="af-spec">' + s + '</div>' : '') + phone(m) + '</div>'
                 + '</div>';
        }
        function section(title, icon, count, cards){
            return '<div class="af-section"><div class="af-title"><i class="ti ' + icon + '"></i>' + title
                 + ' <span class="badge bg-secondary-lt">' + count + '</span></div>'
                 + (count ? '<div class="af-list">' + cards + '</div>' : '<div class="af-empty">없습니다.</div>') + '</div>';
        }

        function render(res){
            var pairs  = res.pairs || [];
            var oneWay = res.one_way || [];
            var none   = res.none || [];

            $('#after-status')
                .attr('class', 'badge ' + (res.after_closed ? 'bg-dark text-white' : 'bg-green-lt'))
                .text(res.after_closed ? '선택 마감됨 (참가자에게 공개)' : '선택 진행 중 (미공개)');
            $('#after-progress').text('선택 ' + (res.chosen || 0) + '/' + (res.total || 0) + '명');

            var pairCards = pairs.map(function(p){
                return '<div class="af-card is-pair">' + person(p.male)
                     + '<div class="af-arrow"><i class="ti ti-heart-filled"></i></div>' + person(p.female) + '</div>';
            }).join('');
            var oneCards = oneWay.map(function(r){
                return '<div class="af-card">' + person(r.from)
                     + '<div class="af-arrow text-muted"><i class="ti ti-arrow-down"></i></div>' + person(r.to) + '</div>';
            }).join('');
            var noneCards = none.map(function(m){ return '<div class="af-card">' + person(m) + '</div>'; }).join('');

            $('#after-body').html(
                section('서로 선택 (번호 교환)', 'ti-heart-filled text-pink', pairs.length, pairCards)
              + section('한쪽만 선택', 'ti-arrow-right', oneWay.length, oneCards)
              + section('선택 안 함', 'ti-user-off', none.length, noneCards)
            );
        }

        function load(){
            if(!currentEventId){ return; }
            $('#after-body').html('<div class="af-empty">불러오는 중...</div>');
            // 화면 안에 "불러오는 중"을 보여주므로 전역 로딩 팝업은 끈다.
            $.ajax({ url: urlTemplate.replace('__ID__', currentEventId), type: 'GET', beforeSend: $.noop, complete: $.noop }).done(function(res){
                render(res || {});
            }).fail(function(){
                $('#after-body').html('<div class="af-empty text-danger">불러오지 못했습니다.</div>');
                $('#after-status, #after-progress').text('');
            });
        }

        return {
            refresh: function(){ load(); },
            open: function(eventId, eventLabel){
                if(!eventId){ return; }
                currentEventId = eventId;
                $('#after-eventLabel').text(eventLabel || '');
                $('#after-body').empty();
                $('#after-status, #after-progress').text('');

                if(!modalEl){
                    modalEl = document.getElementById('afterModal');
                    var ModalClass =
                        (window.tabler && window.tabler.Modal) ||
                        (window.tabler && window.tabler.bootstrap && window.tabler.bootstrap.Modal) ||
                        (window.bootstrap && window.bootstrap.Modal) ||
                        (window.coreui && window.coreui.Modal) ||
                        window.Modal;
                    if(!ModalClass){ console.error('Modal 클래스를 찾을 수 없습니다.'); return; }
                    bsModal = new ModalClass(modalEl);
                }

                bsModal.show();
                load();
            },
        };
    })();
</script>
