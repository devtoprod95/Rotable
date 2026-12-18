@extends('layouts.app')

@section('title', '체크인 — ' . $event->title)

@section('content')
<style>
    /* 현장(모바일) 사용 최적화 — 큰 탭 영역, 또렷한 상태색 */
    .checkin-row{ transition: background .12s ease; cursor:pointer; padding-top:.85rem; padding-bottom:.85rem; }
    .checkin-row:active{ background:#f1f5f9; }
    /* 입장등록 완료자는 카드를 눌러도 아무 동작이 없다 */
    .checkin-row[data-locked="1"]{ cursor:default; }
    .checkin-row[data-locked="1"]:active{ background:inherit; }
    .checkin-row:focus-visible{ outline:3px solid #3b82f6; outline-offset:-3px; }
    .checkin-in{ background:#ecfdf5 !important; border-left:4px solid #34d399; }
    /* 상태별 카드 색: 미배정=색 없음 / 노쇼=빨강 / 이탈자=보라 / 체크인 완료=초록 */
    .checkin-out{ background:#ffffff; border-left:4px solid transparent; }
    .checkin-noshow{ background:#ffe3e3 !important; border-left:6px solid #e03131; }
    .checkin-left{ background:#f8f0fc !important; border-left:4px solid #ae3ec9; }

    /* 상단 현황 */
    .ck-head .ck-updated{ white-space:nowrap; }
    .ck-stats{ display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:.5rem; }
    @media (min-width: 768px){ .ck-stats{ grid-template-columns:repeat(3, minmax(0, 1fr)); } }
    @media (min-width: 1200px){ .ck-stats{ grid-template-columns:repeat(6, minmax(0, 1fr)); } }
    .ck-stat-tile{ border-radius:12px; padding:.6rem .75rem; background:#f8f9fa; border-left:4px solid #adb5bd; }
    .ck-stat-tile .ck-stat-name{ font-size:.8rem; font-weight:700; color:#495057; }
    .ck-stat-tile .ck-stat-num{ font-size:1.9rem; font-weight:800; line-height:1.15; }
    .ck-stat-tile .ck-stat-desc{ font-size:.75rem; color:#868e96; }
    .ck-stat-tile.is-total{ border-left-color:#495057; }
    .ck-stat-tile.is-in{ border-left-color:#2fb344; background:#ebf9ee; } .ck-stat-tile.is-in .ck-stat-num{ color:#2fb344; }
    .ck-stat-tile.is-out{ border-left-color:#adb5bd; } .ck-stat-tile.is-out .ck-stat-num{ color:#6c757d; }
    .ck-stat-tile.is-reg{ border-left-color:#0ca678; background:#e6f7f2; } .ck-stat-tile.is-reg .ck-stat-num{ color:#0ca678; }
    .ck-stat-tile.is-noshow{ border-left-color:#e03131; background:#fff5f5; } .ck-stat-tile.is-noshow .ck-stat-num{ color:#e03131; }
    .ck-stat-tile.is-left{ border-left-color:#ae3ec9; background:#f8f0fc; } .ck-stat-tile.is-left .ck-stat-num{ color:#ae3ec9; }
    .ck-head-actions{ display:grid; grid-template-columns:1fr 1fr; gap:.5rem; }
    .ck-head-actions .btn{ width:100%; min-height:44px; display:inline-flex; align-items:center; justify-content:center; white-space:nowrap; }
    @media (min-width: 768px){
        .ck-head-actions{ grid-template-columns:repeat(2, 1fr); }
    }

    /* 참여자 카드: ① 번호표 · 닉네임/플랫폼/테이블 · 상태  ② 항목명:값 정보  ③ 버튼 */
    .checkin-row{ display:flex; flex-direction:column; padding:.85rem 1rem; }
    .checkin-row .ck-top{ display:flex; align-items:center; gap:.75rem; }
    .checkin-row .ck-ticket{ flex:0 0 auto; width:60px; min-height:52px; border-radius:12px; display:flex; flex-direction:column;
        align-items:center; justify-content:center; line-height:1.1; text-align:center; }
    .checkin-row .ck-ticket .ck-ticket-g{ font-size:.72rem; font-weight:700; opacity:.85; }
    .checkin-row .ck-ticket .ck-ticket-no{ font-size:1.35rem; font-weight:800; }
    .checkin-row .ck-ticket.is-m{ background:#206bc4; color:#fff; }
    .checkin-row .ck-ticket.is-f{ background:#d6336c; color:#fff; }
    .checkin-row .ck-ticket.is-none{ background:#f1f3f5; color:#868e96; font-size:.75rem; font-weight:700; }
    .checkin-row .ck-ticket.is-noshow{ background:#e03131; color:#fff; font-size:.85rem; font-weight:800; }
    .checkin-row .ck-ticket.is-left{ background:#f3d9fa; color:#862e9c; border:1px solid #e599f7; font-size:.8rem; font-weight:800; }
    .checkin-row .ck-ident{ flex:1 1 auto; min-width:0; }
    .checkin-row .ck-name{ font-weight:800; font-size:1.08rem; overflow-wrap:anywhere; line-height:1.3; }
    .checkin-row .ck-sub{ display:flex; flex-wrap:wrap; gap:.25rem; margin-top:.2rem; }
    .checkin-row .ck-status{ flex:0 0 auto; text-align:right; }
    .checkin-row .ck-pill{ display:inline-flex; align-items:center; gap:.25rem; border-radius:999px; padding:.3rem .65rem; font-size:.8rem; font-weight:700; white-space:nowrap; }
    .checkin-row .ck-pill.is-out{ background:#f1f3f5; color:#495057; }
    .checkin-row .ck-pill.is-noshow{ background:#e03131; color:#fff; }
    .checkin-row .ck-pill.is-left{ background:#f3d9fa; color:#862e9c; }
    .checkin-row .ck-pill.is-wait{ background:#fff3bf; color:#8a6d00; }
    .checkin-row .ck-pill.is-done{ background:#0ca678; color:#fff; }
    .checkin-row .ck-info{ margin:.6rem 0 0; padding:.5rem .65rem; background:rgba(0,0,0,.025); border-radius:10px; }
    .checkin-row .ck-info > div{ display:flex; gap:.5rem; font-size:.86rem; line-height:1.55; }
    .checkin-row .ck-info dt{ flex:0 0 58px; color:#868e96; font-weight:700; margin:0; }
    .checkin-row .ck-info dd{ flex:1 1 auto; margin:0; color:#343a40; overflow-wrap:anywhere; }
    .checkin-row .ck-actions{ display:flex; flex-wrap:wrap; gap:.4rem; margin-top:auto; padding-top:.6rem; }
    .checkin-row .ck-actions .btn{ min-height:38px; }
    .checkin-row .ck-actions .btn-checkin-del{ margin-left:auto; }
    /* 성별 보기 + 정렬: 모바일은 위아래 전체 폭, 데스크톱은 한 줄 (행사 상세 참여자와 같은 모양) */
    .ck-view-bar{ display:flex; flex-direction:column; gap:.5rem; }
    .ck-view-bar .ck-gender-tabs{ width:100%; }
    .ck-gender-tabs .btn{ min-height:44px; font-weight:700; font-size:1rem; }
    .ck-sort-select{ min-height:44px; font-weight:600; }
    @media (min-width: 768px){
        .ck-view-bar{ flex-direction:row; align-items:center; }
        .ck-view-bar .ck-gender-tabs{ flex:0 1 420px; }
        .ck-sort-select{ flex:0 0 280px; width:280px; }
    }
    /* 남/여 목록 머리: 현황 숫자를 항목명과 함께 3칸으로 */
    .ck-col-stats{ display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:.3rem; width:100%; }
    .ck-col-stats > div{ background:rgba(255,255,255,.75); border-radius:10px; padding:.35rem .25rem; text-align:center; }
    .ck-col-stats .ck-stat-label{ font-size:.72rem; color:#495057; font-weight:700; }
    .ck-col-stats .ck-stat-val{ font-size:1.15rem; font-weight:800; line-height:1.2; }

    /* 프로필 팝업: 화면 높이 안에서 본문만 스크롤, 닫기(X) 버튼 */
    .swal2-popup.ck-swal{ width:min(560px, calc(100vw - 1rem)); max-height:calc(100dvh - 1rem); }
    .ck-swal .ck-swal-body{ max-height:calc(100dvh - 11rem); overflow-y:auto; -webkit-overflow-scrolling:touch; margin:.5rem 0 0; padding:0 .25rem; }
    .ck-swal .swal2-input, .ck-swal .swal2-select{ min-height:44px; height:auto; font-size:1rem; }

    @media (max-width: 767.98px){
        /* 모바일: 숫자 적당히, 카드 패딩 축소, 버튼은 2열 같은 폭(체크인/취소는 한 줄 전체) */
        .checkin-row{ padding-left:.75rem; padding-right:.75rem; }
        .checkin-row .ck-actions{ display:grid; grid-template-columns:1fr 1fr; }
        .checkin-row .ck-actions .btn{ width:100%; min-height:42px; margin-left:0; }
        .checkin-row .ck-actions .btn-checkin-toggle{ grid-column:1 / -1; }
        .checkin-row .ck-actions.is-odd .btn:last-child{ grid-column:1 / -1; }
    }
</style>

<div class="mt-2">
    <x-event-tabs :event-id="$event->id" active="checkin" />
</div>

<div class="row row-cards">
    {{-- 결과 보기 버튼 (전체 매칭 · 매칭 결과 · 메시지 · 요청) — 공통 파셜 --}}
    @include('admin.rotation._eventResultButtons', ['eventId' => $event->id, 'eventLabel' => $event->label, 'showAfter' => $event->isOneToOne()])

    {{-- 상단: 현황 · 바로가기 버튼 (행사명·타입·일시는 위 탭바에 있으므로 여기서는 보여주지 않는다) --}}
    <div class="col-12">
        <div class="card ck-head">
            {{-- 영역 이름 + 마지막 갱신 시각 (다른 카드와 같은 헤더 형식) --}}
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h3 class="card-title mb-0"><i class="ti ti-chart-bar me-1"></i> 체크인 현황</h3>
                <span class="text-secondary small ck-updated" id="lastUpdated" aria-live="polite"></span>
            </div>
            <div class="card-body">
                {{-- 현황: 항목명 · 큰 숫자 · 보조 설명 (모바일 2칸 / 태블릿 3칸 / PC 6칸)
                     분류: 체크인(이탈 제외) · 미도착(체크인 전) · 노쇼(종료까지 미체크인) · 이탈(체크인 후 이탈 처리) --}}
                <div class="ck-stats" aria-live="polite">
                    <div class="ck-stat-tile is-total">
                        <div class="ck-stat-name">신청 명단</div>
                        <div class="ck-stat-num" id="statTotal">0</div>
                        <div class="ck-stat-desc">체크인 명단 전체</div>
                    </div>
                    <div class="ck-stat-tile is-in">
                        <div class="ck-stat-name">체크인</div>
                        <div class="ck-stat-num" id="statIn">0</div>
                        <div class="ck-stat-desc">체크인율 <span id="statInRate">0</span>% · 이탈 제외</div>
                    </div>
                    <div class="ck-stat-tile is-out">
                        <div class="ck-stat-name">미도착</div>
                        <div class="ck-stat-num" id="statOut">0</div>
                        <div class="ck-stat-desc">아직 체크인 전</div>
                    </div>
                    <div class="ck-stat-tile is-reg">
                        <div class="ck-stat-name">입장등록</div>
                        <div class="ck-stat-num" id="statReg">0</div>
                        <div class="ck-stat-desc">체크인 중 <span id="statRegWait">0</span>명 대기</div>
                    </div>
                    <div class="ck-stat-tile is-noshow">
                        <div class="ck-stat-name">노쇼</div>
                        <div class="ck-stat-num" id="statNoShow">0</div>
                        <div class="ck-stat-desc">종료까지 체크인 안 함</div>
                    </div>
                    <div class="ck-stat-tile is-left">
                        <div class="ck-stat-name">이탈</div>
                        <div class="ck-stat-num" id="statLeft">0</div>
                        <div class="ck-stat-desc">체크인 후 이탈 처리</div>
                    </div>
                </div>
                <div class="progress progress-sm mt-2" role="progressbar" aria-label="체크인 진행률">
                    <div class="progress-bar bg-success" id="statInBar" style="width:0%"></div>
                </div>

                {{-- 바로가기 버튼: 같은 크기 2칸 (입장 QR 은 위 탭바로 옮김) --}}
                <div class="ck-head-actions mt-3">
                    <button type="button" class="btn btn-outline-pink" id="rosterImageBtn">
                        <i class="ti ti-photo-down me-1"></i> 참가자 명단 이미지
                    </button>
                    <button type="button" class="btn btn-outline-primary" id="checkinRefreshBtn">
                        <i class="ti ti-refresh me-1"></i><span>새로고침</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- 음료 선택 (1:1 소개팅) — 입장 전 설정하는 값이라 현황 바로 아래에 둔다. 카드 전체 접기/펼치기 가능 --}}
    @include('admin.rotation._drinkSection')

    {{-- 명단 추가 (한 명씩 입력) --}}
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2" role="button" tabindex="0"
                 data-bs-toggle="collapse" data-bs-target="#addRosterCollapse" aria-expanded="true" aria-controls="addRosterCollapse" style="cursor:pointer;">
                <h3 class="card-title mb-0 d-flex align-items-center gap-1"><i class="ti ti-user-plus me-1"></i> 체크인 명단 추가 <i class="ti ti-chevron-down ck-chevron" aria-hidden="true"></i></h3>
                <span class="badge bg-azure-lt"><i class="ti ti-info-circle me-1"></i> 전화번호 없이 닉네임·플랫폼·성별만 관리해요</span>
            </div>
            <div class="collapse show" id="addRosterCollapse">
            <div class="card-body">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-4">
                        <label for="addName" class="form-label mb-1">닉네임</label>
                        <input type="text" id="addName" class="form-control" placeholder="플랫폼에 등록된 닉네임" maxlength="50" autocomplete="off">
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label mb-1 d-block">플랫폼</label>
                        <div class="btn-group w-100" role="group" aria-label="플랫폼 선택">
                            @foreach ($platformOptions as $opt)
                                <input type="radio" class="btn-check" name="addPlatform" id="addPlatform{{ ucfirst($opt['id']) }}"
                                       value="{{ $opt['id'] }}" autocomplete="off" {{ $loop->first ? 'checked' : '' }}>
                                <label class="btn btn-outline-orange" for="addPlatform{{ ucfirst($opt['id']) }}">{{ $opt['label'] }}</label>
                            @endforeach
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label mb-1 d-block">성별</label>
                        <div class="btn-group w-100" role="group" aria-label="성별 선택">
                            <input type="radio" class="btn-check" name="addGender" id="addGenderM" value="M" autocomplete="off" checked>
                            <label class="btn btn-outline-blue" for="addGenderM">남</label>
                            <input type="radio" class="btn-check" name="addGender" id="addGenderF" value="F" autocomplete="off">
                            <label class="btn btn-outline-pink" for="addGenderF">여</label>
                        </div>
                    </div>
                    {{-- 결제 유형: 매출 화면의 신청자별 결제 유형과 같은 값 (얼리버드는 선착순) --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label mb-1 d-block">결제 유형</label>
                        <div class="btn-group w-100" role="group" aria-label="결제 유형 선택">
                            @foreach ($payTypeOptions as $value => $label)
                                <input type="radio" class="btn-check" name="addPayType" id="addPayType{{ $value }}" value="{{ $value }}" autocomplete="off" {{ $loop->first ? 'checked' : '' }}>
                                <label class="btn {{ ['N' => 'btn-outline-secondary', 'E' => 'btn-outline-purple', 'F' => 'btn-outline-teal', 'T' => 'btn-outline-indigo'][$value] ?? 'btn-outline-secondary' }}" for="addPayType{{ $value }}">{{ $label }}</label>
                            @endforeach
                        </div>
                    </div>
                    {{-- 계좌이체: 플랫폼 수수료·페이백 정책 밖이라 페이백 대신 받은 금액만 적는다 --}}
                    <div class="col-12 col-md-6 ck-add-transfer" style="display:none;">
                        <label for="addPaidAmount" class="form-label mb-1 required">결제 금액 <span class="text-secondary small">(계좌이체로 받은 금액)</span></label>
                        <div class="input-group">
                            <input type="text" id="addPaidAmount" class="form-control text-end" inputmode="numeric" placeholder="예: 30,000" maxlength="12" autocomplete="off">
                            <span class="input-group-text">원</span>
                        </div>
                    </div>
                    {{-- 페이백: 페이백 화면과 같은 데이터. 무료면 고를 수 없고, 계좌이체면 숨긴다. 금액은 행사 참가비로 자동 계산 --}}
                    <div class="col-12 col-md-6 ck-add-payback">
                        <label class="form-label mb-1 d-block">페이백</label>
                        <div class="btn-group w-100" role="group" aria-label="페이백 선택">
                            <input type="radio" class="btn-check" name="addPaybackRate" id="addPaybackNone" value="" autocomplete="off" checked>
                            <label class="btn btn-outline-secondary" for="addPaybackNone">없음</label>
                            @foreach ($rateOptions as $rate => $label)
                                <input type="radio" class="btn-check" name="addPaybackRate" id="addPayback{{ $rate }}" value="{{ $rate }}" autocomplete="off">
                                <label class="btn btn-outline-orange" for="addPayback{{ $rate }}">{{ $rate }}%</label>
                            @endforeach
                        </div>
                    </div>
                    {{-- 페이백 계좌 (페이백을 고르면 보인다, 비워 두고 나중에 넣어도 된다) --}}
                    <div class="col-12 ck-add-account" style="display:none;">
                        <div class="row g-2">
                            <div class="col-6 col-md-3">
                                <label for="addBank" class="form-label mb-1">은행</label>
                                <select id="addBank" class="form-select">
                                    <option value="">선택 안 함</option>
                                    @foreach ($bankOptions as $bank)
                                        <option value="{{ $bank }}">{{ $bank }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label for="addHolder" class="form-label mb-1">예금주</label>
                                <input type="text" id="addHolder" class="form-control" maxlength="30" placeholder="예: 홍길동" autocomplete="off">
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="addAccount" class="form-label mb-1">계좌번호</label>
                                <input type="text" id="addAccount" class="form-control" maxlength="30" inputmode="numeric" placeholder="숫자와 - 만" autocomplete="off">
                            </div>
                        </div>
                    </div>
                </div>
                {{-- 상세페이지 명단 자동 채움용 프로필 (필수 입력) --}}
                <div class="row g-2 align-items-end mt-1">
                    <div class="col-4 col-md-2">
                        <label for="addBirthYear" class="form-label mb-1 required">년생</label>
                        <input type="text" id="addBirthYear" class="form-control" placeholder="97" maxlength="4" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                    </div>
                    <div class="col-4 col-md-2">
                        <label for="addHeight" class="form-label mb-1 required">키 <span class="text-secondary small">(cm)</span></label>
                        <input type="text" id="addHeight" class="form-control" placeholder="175" maxlength="3" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                    </div>
                    <div class="col-4 col-md-3">
                        <label for="addJob" class="form-label mb-1 required">직업</label>
                        <input type="text" id="addJob" class="form-control" placeholder="예: 개발자" maxlength="50" autocomplete="off">
                    </div>
                    <div class="col-12 col-md-5">
                        <label for="addMerit" class="form-label mb-1 required">장점</label>
                        <input type="text" id="addMerit" class="form-control" placeholder="예: 잘 웃고 배려심이 깊어요" maxlength="100" autocomplete="off">
                    </div>
                    <div class="col-12 text-secondary small">
                        <i class="ti ti-info-circle me-1"></i>필수 입력 · 상세페이지 참여자 명단을 자동으로 채울 때 사용돼요. (년생은 2자리로 입력 가능)
                    </div>
                </div>
                {{-- 추가 버튼은 모든 입력(닉네임·플랫폼·성별·년생·키·직업) 아래에 둔다 --}}
                <div class="row g-2 mt-2">
                    <div class="col-12">
                        <button type="button" class="btn btn-primary w-100" id="checkinAddBtn">
                            <i class="ti ti-plus me-1"></i> 추가
                        </button>
                    </div>
                </div>
            </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div id="checkinSearchHint" class="rounded border bg-white px-3 py-2" style="font-size:.88rem; line-height:1.7; color:#495057;">
            <div><i class="ti ti-hand-finger me-1"></i>카드나 <b>체크인</b> 버튼을 누르면 번호표 입력창이 떠요.</div>
            <div><i class="ti ti-point me-1"></i>번호를 입력하면 그 번호로, <b>비워두면 자동 배정</b>돼요.</div>
            <div><i class="ti ti-point me-1"></i>상태: <b>미도착</b> → <b>입장등록 대기</b>(체크인 완료) → <b>입장등록 완료</b> · 종료까지 안 오면 <b>노쇼</b>, 체크인 후 빠지면 <b>이탈</b></div>
        </div>
    </div>

    {{-- 성별 보기 + 정렬 (행사 상세 참여자와 같은 방식). 정렬은 ?sort= 로 유지 --}}
    <div class="col-12">
        <div class="ck-view-bar">
            <div class="btn-group ck-gender-tabs" role="group" aria-label="성별 보기">
                <input type="radio" class="btn-check" name="ckGenderFilter" id="ckgAll" value="" autocomplete="off" checked>
                <label class="btn btn-outline-secondary" for="ckgAll"><i class="ti ti-users me-1"></i>전체</label>
                <input type="radio" class="btn-check" name="ckGenderFilter" id="ckgM" value="M" autocomplete="off">
                <label class="btn btn-outline-blue" for="ckgM">남</label>
                <input type="radio" class="btn-check" name="ckGenderFilter" id="ckgF" value="F" autocomplete="off">
                <label class="btn btn-outline-pink" for="ckgF">여</label>
            </div>
            <select class="form-select ck-sort-select" id="ckSortSelect" aria-label="명단 정렬">
                <option value="ticket">기본 (상태 · 번호표 순)</option>
                <option value="login_desc">최근 접속 순</option>
                <option value="login_asc">오래된 접속 순 (기록 없음 먼저)</option>
                <option value="active_desc">마지막 활동 최신순</option>
                <option value="active_asc">마지막 활동 오래된 순 (기록 없음 먼저)</option>
            </select>
        </div>
    </div>

    {{-- 남 / 여 구분 리스트 --}}
    <div class="col-12">
        <div class="row row-cards">
            {{-- 남 --}}
            <div class="col-12 col-lg-6 ck-col" data-gender-col="M">
                <div class="card">
                    <div class="card-header bg-blue-lt flex-column align-items-stretch gap-2" role="button" tabindex="0" style="cursor:pointer;"
                         data-bs-toggle="collapse" data-bs-target="#maleCollapse" aria-expanded="true" aria-controls="maleCollapse">
                        <h3 class="card-title mb-0 d-flex align-items-center gap-1">
                            👨 남 <span class="text-secondary fw-normal fs-5">· 명단 <span id="maleTotal">0</span>명</span>
                            <i class="ti ti-chevron-down ck-chevron ms-auto" aria-hidden="true"></i>
                        </h3>
                        @include('admin.rotation._participantAverages', ['average' => null])
                        <div class="ck-col-stats">
                            <div><div class="ck-stat-label">체크인</div><div class="ck-stat-val text-blue"><span id="maleIn">0</span></div></div>
                            <div><div class="ck-stat-label">입장등록</div><div class="ck-stat-val text-teal"><span id="maleReg">0</span></div></div>
                            <div><div class="ck-stat-label">미도착</div><div class="ck-stat-val text-secondary"><span id="maleOut">0</span></div></div>
                            <div><div class="ck-stat-label">노쇼</div><div class="ck-stat-val text-red"><span id="maleNoShow">0</span></div></div>
                            <div><div class="ck-stat-label">이탈</div><div class="ck-stat-val text-purple"><span id="maleLeft">0</span></div></div>
                        </div>
                    </div>
                    <div class="collapse show" id="maleCollapse">
                        <div class="list-group list-group-flush" id="maleList" aria-label="남성 참가자 체크인 목록"></div>
                        <div class="text-center text-secondary py-4" id="maleEmpty">참가자가 없습니다.</div>
                    </div>
                </div>
            </div>
            {{-- 여 --}}
            <div class="col-12 col-lg-6 ck-col" data-gender-col="F">
                <div class="card">
                    <div class="card-header bg-pink-lt flex-column align-items-stretch gap-2" role="button" tabindex="0" style="cursor:pointer;"
                         data-bs-toggle="collapse" data-bs-target="#femaleCollapse" aria-expanded="true" aria-controls="femaleCollapse">
                        <h3 class="card-title mb-0 d-flex align-items-center gap-1">
                            👩 여 <span class="text-secondary fw-normal fs-5">· 명단 <span id="femaleTotal">0</span>명</span>
                            <i class="ti ti-chevron-down ck-chevron ms-auto" aria-hidden="true"></i>
                        </h3>
                        @include('admin.rotation._participantAverages', ['average' => null])
                        <div class="ck-col-stats">
                            <div><div class="ck-stat-label">체크인</div><div class="ck-stat-val text-pink"><span id="femaleIn">0</span></div></div>
                            <div><div class="ck-stat-label">입장등록</div><div class="ck-stat-val text-teal"><span id="femaleReg">0</span></div></div>
                            <div><div class="ck-stat-label">미도착</div><div class="ck-stat-val text-secondary"><span id="femaleOut">0</span></div></div>
                            <div><div class="ck-stat-label">노쇼</div><div class="ck-stat-val text-red"><span id="femaleNoShow">0</span></div></div>
                            <div><div class="ck-stat-label">이탈</div><div class="ck-stat-val text-purple"><span id="femaleLeft">0</span></div></div>
                        </div>
                    </div>
                    <div class="collapse show" id="femaleCollapse">
                        <div class="list-group list-group-flush" id="femaleList" aria-label="여성 참가자 체크인 목록"></div>
                        <div class="text-center text-secondary py-4" id="femaleEmpty">참가자가 없습니다.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 개발 도구 (더미/보정) — 운영 화면에서는 접어 둔다 --}}
    @if (! empty($dummyMode) || ! empty($devMode))
    <div class="col-12">
        <div class="card">
            <div class="card-header py-2" role="button" tabindex="0" data-bs-toggle="collapse" data-bs-target="#devToolsCollapse"
                 aria-expanded="false" aria-controls="devToolsCollapse" style="cursor:pointer;">
                <h3 class="card-title mb-0 d-flex align-items-center gap-1"><i class="ti ti-tool me-1"></i> 개발 도구 <i class="ti ti-chevron-down ck-chevron" aria-hidden="true"></i></h3>
            </div>
            <div class="collapse" id="devToolsCollapse">
                <div class="card-body d-flex flex-column flex-md-row flex-md-wrap gap-2">
                    {{-- 더미 데이터 도구: 최고관리자 + 운영(production) 환경이 아닐 때만 --}}
                    @if (! empty($dummyMode))
                        <button type="button" class="btn btn-warning" id="checkinDevOneStepBtn"
                                title="더미 명단 추가 → 더미 체크인 → 더미 입장등록을 한 번에 진행합니다 (개발용)">
                            <i class="ti ti-player-track-next me-1"></i><span>더미 원스텝 (명단→체크인→입장등록)</span>
                        </button>
                        <button type="button" class="btn btn-outline-warning" id="checkinDevRosterBtn"
                                title="체크인 명단에 더미 신청자를 추가합니다 (개발용)">
                            <i class="ti ti-user-plus me-1"></i><span>더미 명단 추가</span>
                        </button>
                        <button type="button" class="btn btn-outline-warning" id="checkinDevCheckInBtn"
                                title="미도착인 사람 전원을 번호표·테이블 자동으로 체크인합니다 (개발용)">
                            <i class="ti ti-checks me-1"></i><span>더미 체크인</span>
                        </button>
                        <button type="button" class="btn btn-outline-warning" id="checkinDevSeedBtn"
                                title="체크인한 사람 기준으로 입장등록 더미 데이터를 생성합니다 (개발용)">
                            <i class="ti ti-flask me-1"></i><span>더미 입장등록</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

<script>
    $(document).ready(function(){
        var listUrl   = "{{ route('admin.rotation.event.rosters.list', ['id' => $event->id]) }}";
        var checkInTpl = "{{ route('admin.rotation.event.rosters.checkIn', ['id' => $event->id, 'rosterId' => '__RID__']) }}";
        var deleteUrl = "{{ route('admin.rotation.event.rosters.delete', ['id' => $event->id]) }}";
        var addUrl    = "{{ route('admin.rotation.event.rosters.add', ['id' => $event->id]) }}";
        var updateTpl = "{{ route('admin.rotation.event.rosters.update', ['id' => $event->id, 'rosterId' => '__RID__']) }}";
        var ticketTpl = "{{ route('admin.rotation.event.rosters.ticket', ['id' => $event->id, 'rosterId' => '__RID__']) }}";
        var leaveTpl  = "{{ route('admin.rotation.event.rosters.leave', ['id' => $event->id, 'rosterId' => '__RID__']) }}";
        var restoreTpl = "{{ route('admin.rotation.event.rosters.restore', ['id' => $event->id, 'rosterId' => '__RID__']) }}";
        var devSeedUrl = "{{ route('admin.rotation.event.rosters.devSeed', ['id' => $event->id]) }}";
        var devRosterUrl = "{{ route('admin.rotation.event.rosters.devSeedRosters', ['id' => $event->id]) }}";
        var devCheckInUrl = "{{ route('admin.rotation.event.rosters.devCheckIn', ['id' => $event->id]) }}";

        // 체크인 명단 추가 영역: 기본은 펼침. 사용자가 접으면 그 상태를 기억해 새로고침 후에도 접어 둔다.
        (function(){
            var KEY = 'rotable.checkin.addRosterCollapsed';
            var el = document.getElementById('addRosterCollapse');
            if(!el){ return; }
            var collapsed = false;
            try { collapsed = localStorage.getItem(KEY) === '1'; } catch(e) { /* 저장소 사용 불가 시 기본(펼침) */ }
            if(collapsed){
                el.classList.remove('show');
                $('[data-bs-target="#addRosterCollapse"]').attr('aria-expanded', 'false');
            }
            function save(v){ try { localStorage.setItem(KEY, v ? '1' : '0'); } catch(e) {} }
            el.addEventListener('hidden.bs.collapse', function(e){ if(e.target === el){ save(true); } });
            el.addEventListener('shown.bs.collapse', function(e){ if(e.target === el){ save(false); } });
        })();

        // 개발 도구: 기본은 접힘. 마지막에 열어 둔 상태를 기억해 새로고침 후에도 열어 둔다.
        (function(){
            var KEY = 'rotable.checkin.devToolsOpen';
            var el = document.getElementById('devToolsCollapse');
            if(!el){ return; }
            var open = false;
            try { open = localStorage.getItem(KEY) === '1'; } catch(e) { /* 저장소 사용 불가 시 기본(접힘) */ }
            if(open){
                el.classList.add('show');
                $('[data-bs-target="#devToolsCollapse"]').attr('aria-expanded', 'true');
            }
            function save(v){ try { localStorage.setItem(KEY, v ? '1' : '0'); } catch(e) {} }
            el.addEventListener('shown.bs.collapse', function(e){ if(e.target === el){ save(true); } });
            el.addEventListener('hidden.bs.collapse', function(e){ if(e.target === el){ save(false); } });
        })();

        // 남/여 명단: 기본은 펼침. 접은 상태는 기억해 새로고침 후에도 유지한다. (헤더에서 Enter/Space 로도 토글)
        ['male', 'female'].forEach(function(g){
            var KEY = 'rotable.checkin.' + g + 'ListCollapsed';
            var el = document.getElementById(g + 'Collapse');
            if(!el){ return; }
            var $head = $('[data-bs-target="#' + g + 'Collapse"]');
            var collapsed = false;
            try { collapsed = localStorage.getItem(KEY) === '1'; } catch(e) { /* 저장소 사용 불가 시 기본(펼침) */ }
            if(collapsed){
                el.classList.remove('show');
                $head.attr('aria-expanded', 'false');
            }
            function save(v){ try { localStorage.setItem(KEY, v ? '1' : '0'); } catch(e) {} }
            el.addEventListener('hidden.bs.collapse', function(e){ if(e.target === el){ save(true); } });
            el.addEventListener('shown.bs.collapse', function(e){ if(e.target === el){ save(false); } });
            $head.on('keydown', function(e){
                if(e.target !== this){ return; }
                if(e.key === 'Enter' || e.key === ' '){ e.preventDefault(); this.click(); }
            });
        });

        var rosters = [];
        var tableRatios = [];  // 테이블별 성비 (load 때 갱신, 번호표 모달에서도 재사용)
        // 이 행사의 테이블 목록 (체크인 때 테이블 지정용)
        var TABLES = @json($tables->map(fn($t) => ['id' => $t->id, 'table_no' => $t->table_no])->values());
        // 1:1 소개팅 여부 — true 면 테이블당 같은 성별 1명 제약(이미 찬 테이블은 드롭다운에서 숨김)
        var IS_ONE_TO_ONE = @json($event->isOneToOne());
        // 종료(X)된 행사 — 체크인/체크인 취소를 막는다. (카드를 눌러도 아무 동작 안 함, 버튼도 숨김)
        var IS_CLOSED = @json($event->status === \App\Models\EventRound::STATUS_CLOSED);

        // 플랫폼 표시 라벨/색상 (문토/프립)
        var PLATFORM_LABEL = @json(collect($platformOptions)->pluck('label', 'id'));
        var PLATFORM_BADGE = { munto: 'bg-orange-lt', frip: 'bg-cyan-lt' };
        // 결제 유형 라벨/색상 (정가/얼리버드/무료) — 매출 화면과 같은 값
        var PAY_TYPE_LABEL = @json($payTypeOptions);
        var RATE_LABEL     = @json($rateOptions);
        var BANKS          = @json($bankOptions);
        var PAY_TYPE_BADGE = { N: 'bg-secondary-lt', E: 'bg-purple-lt', F: 'bg-teal-lt', T: 'bg-indigo-lt' };
        // 금액 입력칸: 숫자만 남기고 천 단위 쉼표를 붙인다.
        function moneyText(v){ var d = String(v == null ? '' : v).replace(/\D/g, ''); return d ? Number(d).toLocaleString('ko-KR') : ''; }
        var TICKET_MAX = {{ \App\Services\Rotation\RosterService::TICKET_MAX }};

        function esc(v){ return $('<div>').text(v == null ? '' : v).html(); }
        function genderText(g){ return g === 'F' ? '여' : '남'; }
        function findRoster(id){ return rosters.find(function(x){ return String(x.id) === String(id); }); }

        // 자동 배정 시 받게 될 번호(예상): 그 성별에서 쓰이지 않은 가장 작은 번호.
        // 서버가 최종 결정하며(이미 입장등록한 번호도 피함), 실제 배정 결과는 처리 후 알려준다.
        function nextTicketHint(gender){
            var used = {};
            rosters.forEach(function(x){
                if((x.gender === 'F') === (gender === 'F') && x.ticket_no){ used[x.ticket_no] = true; }
            });
            var n = 1;
            while(used[n]){ n++; }
            return n;
        }

        // 명단 분류 집계 (상단 현황 · 남/여 열 공통). 한 사람은 아래 중 정확히 한 곳에만 들어간다.
        //  - 체크인: 체크인했고 이탈하지 않음 (그중 입장등록 완료 / 대기로 다시 나뉜다)
        //  - 미도착: 아직 체크인 전 (행사 진행 중)
        //  - 노쇼: 종료(X)될 때까지 체크인 안 함 (서버 is_no_show)
        //  - 이탈: 체크인 후 이탈 처리 (서버 is_left = EventRoster::isLeft())
        function classify(rows){
            var c = { total: rows.length, attend: 0, reg: 0, wait: 0, out: 0, noShow: 0, left: 0 };
            rows.forEach(function(r){
                if(r.is_left){ c.left++; }
                else if(r.checked_in){ c.attend++; if(r.registered){ c.reg++; } else { c.wait++; } }
                else if(r.is_no_show){ c.noShow++; }
                else { c.out++; }
            });
            return c;
        }

        function renderStats(){
            var c    = classify(rosters);
            var rate = c.total > 0 ? Math.round(c.attend * 100 / c.total) : 0;
            $('#statTotal').text(c.total);
            $('#statIn').text(c.attend);
            $('#statOut').text(c.out);
            $('#statReg').text(c.reg);
            $('#statNoShow').text(c.noShow);
            $('#statLeft').text(c.left);
            $('#statInRate').text(rate);
            $('#statInBar').css('width', rate + '%');
            $('#statRegWait').text(c.wait);
        }

        // 정렬: ① 미배정(아직 체크인 안 함·노쇼) → ② 이탈자(체크인 후 번호표 해제) → ③ 체크인 완료(번호 순) → 닉네임 순
        function byTicketThenName(a, b){
            function rank(r){ return !r.checked_in ? 0 : (!r.ticket_no ? 1 : 2); }
            var ar = rank(a);
            var br = rank(b);
            if(ar !== br){ return ar - br; }
            // 번호표 순 (미배정은 뒤)
            var ta = a.ticket_no == null ? Infinity : a.ticket_no;
            var tb = b.ticket_no == null ? Infinity : b.ticket_no;
            if(ta !== tb){ return ta < tb ? -1 : 1; }
            // ③ 닉네임 순
            return (a.name || '').localeCompare(b.name || '', 'ko');
        }

        // 선택한 정렬(#ckSortSelect)의 비교 함수. 접속·활동 시각은 입장등록한 회원(r.member)만 있고,
        // 기록이 없으면 가장 오래된 것으로 본다. 값이 같으면 기본 정렬(상태·번호표)을 따른다.
        function currentSort(){
            var mode = $('#ckSortSelect').val() || 'ticket';
            var field = mode.indexOf('login') === 0 ? 'last_login_at' : (mode.indexOf('active') === 0 ? 'last_active_at' : null);
            if(!field){ return byTicketThenName; }
            var dir = mode.slice(-3) === 'asc' ? 1 : -1;
            function at(r){ return (r.member && r.member[field]) ? String(r.member[field]) : ''; }
            return function(a, b){
                var va = at(a), vb = at(b);
                if(va !== vb){ return (va < vb ? -1 : 1) * dir; }
                return byTicketThenName(a, b);
            };
        }

        // 참여자 카드 1장. 행 전체를 탭하면 체크인(번호표 입력/자동) 또는 취소, 아래 버튼으로 프로필/번호·테이블/삭제.
        function hhmm(v){ return v ? String(v).slice(-5) : ''; }
        function row(r){
            var inState = r.checked_in;
            // 이탈자(체크인 후 번호표 해제)는 체크인 완료(초록)와 다른 색으로 구분한다.
            var stateCls = !inState ? (r.is_no_show ? 'checkin-noshow' : 'checkin-out') : (r.ticket_no ? 'checkin-in' : 'checkin-left');
            var nickname = r.name || '닉네임 없음';
            var name = r.name ? esc(r.name) : '<span class="text-secondary">닉네임 없음</span>';
            var pfLabel = PLATFORM_LABEL[r.platform] || r.platform || '';
            var pf = pfLabel
                ? `<span class="badge ${PLATFORM_BADGE[r.platform] || 'bg-secondary-lt'}">${esc(pfLabel)}</span>` : '';
            // 결제 유형 배지: 정가·얼리버드·무료·계좌이체 모두 표시 (계좌이체는 받은 금액도)
            var payTypeCode = r.pay_type || 'N';
            var payText     = PAY_TYPE_LABEL[payTypeCode] || payTypeCode;
            if(payTypeCode === 'T'){ payText += ' · ' + (r.paid_amount != null ? Number(r.paid_amount).toLocaleString('ko-KR') + '원' : '금액 미입력'); }
            pf += `<span class="badge ${PAY_TYPE_BADGE[payTypeCode] || 'bg-secondary-lt'}">${esc(payText)}</span>`;
            // 페이백 배지: 비율 · 금액 · 입금 상태 (입금 완료=초록, 대기=주황)
            if(r.payback){
                var pbText = '페이백 ' + r.payback.rate + '% · ' + Number(r.payback.amount || 0).toLocaleString('ko-KR') + '원 · ' + (r.payback.done ? '입금 완료' : '입금 대기');
                pf += `<span class="badge ${r.payback.done ? 'bg-green-lt' : 'bg-orange-lt'}"><i class="ti ti-cash me-1"></i>${esc(pbText)}</span>`;
            }

            // ① 번호표 박스 (성별 색). 이탈 처리된 사람은 번호 미배정이 아니라 "이탈자"로 따로 표시한다.
            var ticket = r.ticket_no
                ? `<div class="ck-ticket ${r.gender === 'F' ? 'is-f' : 'is-m'}" aria-label="${genderText(r.gender)} ${r.ticket_no}번">`
                  + `<span class="ck-ticket-g">${genderText(r.gender)}</span><span class="ck-ticket-no">${r.ticket_no}</span></div>`
                : (inState
                    ? `<div class="ck-ticket is-left" aria-label="이탈자">이탈자</div>`
                    : (r.is_no_show
                        ? `<div class="ck-ticket is-noshow" aria-label="노쇼">노쇼</div>`
                        : `<div class="ck-ticket is-none">번호<br>미배정</div>`));

            // 테이블 (체크인한 사람만. 미지정이면 입장등록이 막히므로 경고)
            // 이탈(환불) 처리된 사람: 체크인은 남아 있지만 번호표·테이블이 비워진 상태
            var isLeft = inState && !r.ticket_no;
            var tableBadge = '';
            if(inState && !isLeft){
                tableBadge = r.rotation_table_id
                    ? `<span class="badge bg-azure-lt"><i class="ti ti-armchair me-1"></i>${tableNoById(r.rotation_table_id)}번 테이블</span>`
                    : `<span class="badge bg-red-lt"><i class="ti ti-alert-triangle me-1"></i>테이블 미지정</span>`;
            }

            // 상태: 미도착 → 체크인(입장등록 대기) → 입장등록 완료 / 이탈
            var status = !inState
                ? (r.is_no_show
                    ? '<span class="ck-pill is-noshow"><i class="ti ti-user-x"></i>노쇼</span>'
                    : '<span class="ck-pill is-out"><i class="ti ti-clock"></i>미도착</span>')
                : (isLeft
                    ? '<span class="ck-pill is-left"><i class="ti ti-door-exit"></i>이탈</span>'
                    : (r.registered
                        ? '<span class="ck-pill is-done"><i class="ti ti-user-check"></i>입장등록 완료</span>'
                        : '<span class="ck-pill is-wait"><i class="ti ti-hourglass"></i>입장등록 대기</span>'));

            // ② 정보: 항목명 : 값
            var prof = [];
            if(r.birth_year){ prof.push(String(r.birth_year).slice(-2) + '년생'); }
            if(r.height){ prof.push(r.height + 'cm'); }
            if(r.job){ prof.push(esc(r.job)); }
            var info = `<div><dt>프로필</dt><dd>${prof.length ? prof.join(' · ') : '<span class="text-danger">미입력</span>'}</dd></div>`;
            if(r.merit){ info += `<div><dt>장점</dt><dd>${esc(r.merit)}</dd></div>`; }
            var times = [];
            if(inState && r.checked_in_at){ times.push('체크인 ' + esc(hhmm(r.checked_in_at))); }
            if(r.registered && r.registered_at){ times.push('입장등록 ' + esc(hhmm(r.registered_at))); }
            if(times.length){ info += `<div><dt>시각</dt><dd>${times.join(' · ')}</dd></div>`; }
            if(r.registered && r.member){
                info += `<div><dt>접속</dt><dd>${r.member.last_login_at ? '마지막 로그인 ' + esc(String(r.member.last_login_at).slice(5)) : '<span class="text-secondary">로그인 기록 없음</span>'}${r.member.last_active_at ? ' · 마지막 활동 ' + esc(String(r.member.last_active_at).slice(5)) : ' · <span class="text-secondary">마지막 활동 기록 없음</span>'}</dd></div>`;
                info += `<div><dt>리뷰</dt><dd>${r.member.result_reviewed_at
                    ? '<span class="badge bg-green-lt"><i class="ti ti-photo-check me-1"></i>첨부 완료</span> <span class="text-secondary small">' + esc(String(r.member.result_reviewed_at).slice(5)) + '</span>'
                    : '<span class="badge bg-secondary-lt">미첨부</span>'}</dd></div>`;
            }

            // ③ 버튼: 체크인/취소(주요) · 프로필 · 번호·테이블(체크인 후, 입장등록 전) · 삭제(미도착일 때만)
            // 입장등록을 마친 사람은 체크인 취소가 막혀 있으므로(서버 거부) 버튼을 보이지 않는다.
            // 이탈 기록이 있어 원복할 수 있는 사람은 체크인 취소 대신 "이탈 원복"만 제공한다.
            var canRestore = isLeft && !!r.can_restore;
            // 체크인 토글이 막힌 카드: 입장등록 완료 · 원복 대상 이탈자 · 종료된 행사
            var toggleLocked = (inState && r.registered) || canRestore || IS_CLOSED;
            var toggleBtn = toggleLocked ? '' : inState
                ? `<button type="button" class="btn btn-sm btn-outline-warning btn-checkin-toggle" data-id="${r.id}"`
                  + ` aria-label="${esc(nickname)} 체크인 취소"><i class="ti ti-arrow-back-up me-1"></i>체크인 취소</button>`
                : `<button type="button" class="btn btn-sm btn-success btn-checkin-toggle" data-id="${r.id}"`
                  + ` aria-label="${esc(nickname)} 체크인"><i class="ti ti-check me-1"></i>체크인</button>`;
            var profBtn = `<button type="button" class="btn btn-sm btn-outline-secondary btn-checkin-profile"`
                  + ` data-id="${r.id}" aria-label="${esc(nickname)} 프로필 입력·수정"><i class="ti ti-id me-1"></i>프로필</button>`;
            var ticketBtn = (inState && !r.registered && !isLeft)
                ? `<button type="button" class="btn btn-sm btn-outline-primary btn-checkin-ticket"`
                  + ` data-id="${r.id}" aria-label="${esc(nickname)} 번호표 변경"><i class="ti ti-edit me-1"></i>번호·테이블</button>` : '';
            // 입장등록을 마친 사람만: 회원 상세정보 모달
            var memberBtn = ((r.registered || isLeft) && r.member)
                ? `<button type="button" class="btn btn-sm btn-outline-azure btn-checkin-member"`
                  + ` data-id="${r.id}" aria-label="${esc(nickname)} 회원 상세보기"><i class="ti ti-user-search me-1"></i>회원 상세보기</button>`
                  + (isLeft ? '' : `<button type="button" class="btn btn-sm btn-outline-orange btn-member-login"`
                  + ` data-member-id="${r.member.id}" aria-label="${esc(nickname)} 회원으로 로그인"><i class="ti ti-login-2 me-1"></i>회원으로 로그인</button>`) : '';
            var delBtn = inState ? ''
                : `<button type="button" class="btn btn-sm btn-outline-danger btn-checkin-del"`
                  + ` data-id="${r.id}" data-name="${esc(nickname)}" aria-label="${esc(nickname)} 명단에서 삭제">`
                  + `<i class="ti ti-trash me-1"></i>삭제</button>`;

            // 체크인한 사람 이탈(환불) 처리: 환불 비율 선택 → 입금 완료 + 좌석·번호표 해제
            var leaveBtn = (inState && !isLeft)
                ? `<button type="button" class="btn btn-sm btn-outline-danger btn-checkin-leave"`
                  + ` data-id="${r.id}" data-name="${esc(nickname)}" aria-label="${esc(nickname)} 환불·이탈 처리"><i class="ti ti-door-exit me-1"></i>환불·이탈</button>` : '';

            // 이탈 처리 원복: 환불 입금 완료 취소 + 번호표·테이블·좌석 복구
            var restoreBtn = canRestore
                ? `<button type="button" class="btn btn-sm btn-warning btn-checkin-restore"`
                  + ` data-id="${r.id}" data-name="${esc(nickname)}" aria-label="${esc(nickname)} 이탈 원복"><i class="ti ti-arrow-back-up me-1"></i>이탈 원복</button>` : '';

            // 모바일 2열 버튼 줄: 보조 버튼(프로필·번호·테이블·삭제)이 홀수면 마지막 버튼을 한 줄 전체로 (혼자 반쪽 차지 방지)
            var secondaryCount = [profBtn, memberBtn, ticketBtn, leaveBtn, restoreBtn, delBtn].filter(function(b){ return b; }).length + (memberBtn && !isLeft ? 1 : 0); // 로그인 버튼이 함께 있으면 memberBtn 은 버튼 2개

            return `<div class="list-group-item checkin-row ${stateCls}"`
                +      ` role="${toggleLocked ? 'group' : 'button'}" tabindex="${toggleLocked ? '-1' : '0'}" data-id="${r.id}"`
                +      ` data-locked="${toggleLocked ? '1' : '0'}"`
                +      ` aria-pressed="${inState ? 'true' : 'false'}"`
                +      ` aria-label="${esc(nickname)} ${esc(pfLabel)} ${inState ? '체크인됨, 탭하면 취소' : '미도착, 탭하면 체크인'}">`
                +   `<div class="ck-top">${ticket}`
                +     `<div class="ck-ident"><div class="ck-name">${name}</div><div class="ck-sub">${pf}${tableBadge}</div></div>`
                +     `<div class="ck-status">${status}</div>`
                +   `</div>`
                +   `<dl class="ck-info">${info}</dl>`
                +   `<div class="ck-actions${secondaryCount % 2 === 1 ? ' is-odd' : ''}">${toggleBtn}${restoreBtn}${profBtn}${memberBtn}${ticketBtn}${leaveBtn}${delBtn}</div>`
                + `</div>`;
        }

        function fillColumn(prefix, rows){
            var c = classify(rows);
            $('#' + prefix + 'In').text(c.attend);
            $('#' + prefix + 'Reg').text(c.reg);
            $('#' + prefix + 'Out').text(c.out);
            $('#' + prefix + 'NoShow').text(c.noShow);
            $('#' + prefix + 'Left').text(c.left);
            $('#' + prefix + 'Total').text(c.total);
            var listSel  = '#' + prefix + 'List';
            var emptySel = '#' + prefix + 'Empty';
            if(rows.length === 0){
                $(listSel).empty();
                $(emptySel).show();
            } else {
                $(emptySel).hide();
                $(listSel).html(rows.slice().sort(currentSort()).map(row).join(''));
            }
        }

        function render(){
            var rows = rosters;
            renderStats();

            var males   = rows.filter(function(r){ return r.gender !== 'F'; }); // 성별은 M/F 필수, 그 외는 남으로 귀속
            var females = rows.filter(function(r){ return r.gender === 'F'; });

            fillColumn('male',   males);
            fillColumn('female', females);
            equalizeRows();
        }

        // 남/여 칸을 나란히 볼 때(PC 좌우 2칸) 같은 순번 카드의 높이를 큰 쪽에 맞춘다. (모바일 1열이면 해제)
        function equalizeRows(){
            var $rows = $('.checkin-row').css('min-height', '');
            if(window.innerWidth < 992 || $('input[name="ckGenderFilter"]:checked').val()){ return; }
            var m = $('#maleList .checkin-row:visible').get();
            var f = $('#femaleList .checkin-row:visible').get();
            for(var i = 0; i < Math.min(m.length, f.length); i++){
                var h = Math.max(m[i].offsetHeight, f[i].offsetHeight);
                m[i].style.minHeight = h + 'px';
                f[i].style.minHeight = h + 'px';
            }
        }
        $(window).on('resize', equalizeRows);
        $(document).on('shown.bs.collapse hidden.bs.collapse', '#maleCollapse, #femaleCollapse', equalizeRows);

        // 성별 보기: 고른 성별 칸만 남기고 넓게 (전체면 좌우 반반)
        $('input[name="ckGenderFilter"]').on('change', function(){
            var g = $('input[name="ckGenderFilter"]:checked').val();
            $('.ck-col').each(function(){
                var hide = !!g && $(this).data('gender-col') !== g;
                $(this).toggleClass('d-none', hide)
                       .toggleClass('col-lg-6', !g)
                       .toggleClass('col-lg-12', !!g);
            });
            equalizeRows();
        });

        // 정렬: 바꾸면 다시 그리고, ?sort= 에 남겨 새로고침·자동 갱신에도 유지한다. (알 수 없는 값은 무시)
        (function(){
            var saved = new URL(window.location.href).searchParams.get('sort');
            if(saved && $('#ckSortSelect option[value="' + saved.replace(/[^a-z_]/g, '') + '"]').length){
                $('#ckSortSelect').val(saved);
            }
        })();
        $('#ckSortSelect').on('change', function(){
            var url = new URL(window.location.href);
            if(this.value === 'ticket'){ url.searchParams.delete('sort'); } else { url.searchParams.set('sort', this.value); }
            history.replaceState(null, '', url);
            render();
        });

        // 목록 조회. 동시에 여러 번 요청되지 않도록 진행 중이면 건너뛴다.
        // 처음 열 때와 [새로고침] 버튼에서 쓰고, 마지막 갱신 시각과 실패 여부를 화면에 표시한다.
        var loading = false;
        // 전역 로딩 팝업(beforeSend/complete)을 건너뛰는 ajax 옵션. 요청마다 팝업이 열렸다 닫히며 깜빡이는 것을 막는다.
        var QUIET_AJAX = { beforeSend: function(){}, complete: function(){} };

        function pad(n){ return (n < 10 ? '0' : '') + n; }
        // 테이블별 성비 보관. (번호표 모달의 ratioModalHtml 에서 사용 — 화면에는 따로 그리지 않는다)
        function renderTableRatios(ratios){
            tableRatios = ratios || [];
        }

        // 번호표 모달 등에 끼워 넣을 "테이블별 성비" 요약 HTML. (테이블이 없으면 빈 문자열)
        function ratioModalHtml(){
            if(!tableRatios.length){ return ''; }
            var cells = tableRatios.map(function(r){
                var m = r.male || 0, f = r.female || 0, total = r.total || 0;
                var balanced = (m === f);
                var headBg = total === 0 ? '#94a3b8' : (balanced ? '#16a34a' : '#f59e0b');
                return '<div style="border-radius:10px;overflow:hidden;box-shadow:0 1px 3px rgba(20,30,60,.12);min-width:92px;">'
                     +   '<div style="background:' + headBg + ';color:#fff;font-weight:800;font-size:0.82rem;padding:3px 6px;">' + r.table_no + '번</div>'
                     +   '<div style="display:flex;">'
                     +     '<div style="flex:1;background:#eff6ff;padding:5px 2px;"><span style="color:#2563eb;font-weight:800;font-size:1.05rem;">' + m + '</span><div style="font-size:0.65rem;color:#2563eb;">남</div></div>'
                     +     '<div style="flex:1;background:#fdf2f8;padding:5px 2px;"><span style="color:#db2777;font-weight:800;font-size:1.05rem;">' + f + '</span><div style="font-size:0.65rem;color:#db2777;">여</div></div>'
                     +   '</div>'
                     + '</div>';
            }).join('');
            return '<div style="margin-top:14px;">'
                 +   '<div style="font-size:0.82rem;color:#64748b;margin-bottom:8px;">📊 현재 테이블별 성비 (자리 안내 참고)</div>'
                 +   '<div style="display:flex;flex-wrap:wrap;gap:8px;justify-content:center;">' + cells + '</div>'
                 + '</div>';
        }

        // 목록을 다시 불러온다. 호출한 쪽이 끝나길 기다릴 수 있도록 jqXHR(프라미스)을 돌려준다.
        //  silent === true 면 전역 로딩 팝업('처리 중...')을 띄우지 않는다. (원스텝처럼 여러 요청을 묶을 때)
        function load(silent){
            if(loading){ return $.Deferred().resolve().promise(); }
            loading = true;
            var $btn = $('#checkinRefreshBtn');
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>');
            return $.ajax($.extend({ url: listUrl, type: 'GET' }, silent === true ? QUIET_AJAX : {})).done(function(res){
                rosters = (res && res.data) ? res.data : [];
                render();
                $('.ck-col').each(function(){
                    var gender  = this.dataset.genderCol.toLowerCase();
                    var average = res?.averages?.[gender];
                    $(this).find('[data-avg-age]').text(average?.age == null ? '-' : average.age + '세');
                    $(this).find('[data-avg-height]').text(average?.height == null ? '-' : average.height + 'cm');
                });
                renderTableRatios((res && res.table_ratios) ? res.table_ratios : []);
                var d = new Date();
                $('#lastUpdated').removeClass('text-danger').addClass('text-secondary')
                    .text('마지막 갱신 ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds()));
            }).fail(function(){
                $('#lastUpdated').removeClass('text-secondary').addClass('text-danger')
                    .text('갱신 실패 — 새로고침을 눌러 주세요');
            }).always(function(){
                loading = false;
                $btn.prop('disabled', false).html('<i class="ti ti-refresh me-1"></i><span>새로고침</span>');
            });
        }

        // 수동 새로고침 버튼
        $('#checkinRefreshBtn').on('click', load);

        // [개발용] 더미 입장등록: 체크인한 사람 기준으로 회원·좌석을 생성한다.
        $('#checkinDevSeedBtn').on('click', async function(){
            var inCnt = rosters.filter(function(r){ return r.checked_in; }).length;
            if(inCnt === 0){
                await salert({ text: '체크인한 사람이 없습니다. 먼저 체크인을 진행해 주세요.', cancel: false });
                return;
            }
            var ok = await Swal.fire({
                icon: 'question',
                title: '더미 입장등록 생성',
                html: '현재 <b>체크인 ' + inCnt + '명</b> 기준으로<br>입장등록(회원) 더미 데이터를 생성할까요?'
                    + '<div class="text-secondary small mt-1">이미 입장등록된 번호는 건너뜁니다. (개발용)</div>',
                showCancelButton: true, reverseButtons: true,
                confirmButtonText: '생성', cancelButtonText: '취소',
                confirmButtonColor: '#3085d6', cancelButtonColor: '#d33'
            });
            if(!ok.isConfirmed){ return; }

            var $btn = $(this);
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>');
            $.ajax({
                url: devSeedUrl, type: 'POST',
                success: function(res){
                    // 자리가 없어 입장등록되지 않은 사람이 있으면 경고로 알린다. (사유는 서버 메시지에 포함)
                    Swal.fire({
                        icon: (res?.no_seat ?? 0) > 0 ? 'warning' : 'success',
                        title: (res?.no_seat ?? 0) > 0 ? '일부 미처리' : '완료',
                        text: res?.msg || ('생성 ' + (res?.created ?? 0) + '건'),
                        confirmButtonText: '확인', confirmButtonColor: '#3085d6'
                    });
                    load();
                },
                error: function(xhr){ showError(xhr, '더미 입장등록 생성에 실패했습니다.'); }
            }).always(function(){
                $btn.prop('disabled', false).html('<i class="ti ti-flask me-1"></i><span>더미 입장등록</span>');
            });
        });

        // [개발용] 더미 명단 추가: 남/여 인원을 입력받아 체크인 명단에 더미 신청자를 만든다.
        //  기본값은 테이블 수 기준 (1:1 = 테이블당 1명, 와인 = 테이블당 3명)
        $('#checkinDevRosterBtn').on('click', async function(){
            var per = IS_ONE_TO_ONE ? 1 : 3;
            var def = Math.max(1, TABLES.length * per);
            var numInput = function(id, label, color){
                return '<div style="flex:1;text-align:left;">'
                     +   '<label for="' + id + '" style="font-size:0.85rem;font-weight:700;color:' + color + ';display:block;margin-bottom:4px;">' + label + '</label>'
                     +   '<input id="' + id + '" type="number" class="swal2-input" value="' + def + '" min="0" max="100" inputmode="numeric" style="width:100%;margin:0;box-sizing:border-box;">'
                     + '</div>';
            };
            var ans = await Swal.fire({
                title: '더미 명단 추가',
                html: '<div style="display:flex;gap:10px;">' + numInput('swal-dev-m', '👨 남성', '#1d4ed8') + numInput('swal-dev-f', '👩 여성', '#be185d') + '</div>'
                    + '<div class="text-secondary small mt-2">닉네임은 더미남N / 더미여N 으로 만들어져요. (개발용)</div>',
                showCancelButton: true, reverseButtons: true, focusConfirm: true,
                confirmButtonText: '추가', cancelButtonText: '취소',
                confirmButtonColor: '#3085d6', cancelButtonColor: '#d33',
                preConfirm: function(){
                    var m = parseInt(document.getElementById('swal-dev-m').value || '0', 10);
                    var f = parseInt(document.getElementById('swal-dev-f').value || '0', 10);
                    if(isNaN(m) || isNaN(f) || m < 0 || f < 0 || m > 100 || f > 100){
                        Swal.showValidationMessage('0~100 사이 숫자로 입력해 주세요.');
                        return false;
                    }
                    if(m + f === 0){
                        Swal.showValidationMessage('1명 이상 입력해 주세요.');
                        return false;
                    }
                    return { male: m, female: f };
                }
            });
            if(!ans.isConfirmed || !ans.value){ return; }

            var $btn = $(this);
            var original = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>');
            $.ajax({
                url: devRosterUrl, type: 'POST', data: ans.value,
                success: function(res){
                    Swal.fire({ icon: 'success', text: res?.msg || '추가했습니다.', timer: 2000, showConfirmButton: false });
                    load();
                },
                error: function(xhr){ showError(xhr, '더미 명단 추가에 실패했습니다.'); }
            }).always(function(){
                $btn.prop('disabled', false).html(original);
            });
        });

        // [개발용] 원스텝: 더미 명단 추가 → 더미 체크인 → 더미 입장등록을 순서대로 한 번에 실행한다.
        //  각 단계는 위의 개별 버튼과 같은 서버 API 를 쓴다. 한 단계라도 실패하면 거기서 멈추고 알려준다.
        //  단계는 성공했어도 자리가 없어 체크인·입장등록되지 않은 사람이 있으면 결과에서 경고로 알려준다.
        $('#checkinDevOneStepBtn').on('click', async function(){
            if(!TABLES.length){
                await salert({ text: '테이블이 없습니다. 행사 상세에서 테이블을 먼저 추가해 주세요.', cancel: false });
                return;
            }

            // 1:1 은 테이블당 성별 1명이라 자리 수에 상한이 있다.
            //  이미 있는 명단(미도착 포함)은 원스텝에서 먼저 체크인되므로 그만큼 자리를 쓴 것으로 본다.
            var countOf = function(g){ return rosters.filter(function(r){ return r.gender === g; }).length; };
            var freeM   = IS_ONE_TO_ONE ? Math.max(0, TABLES.length - countOf('M')) : null;
            var freeF   = IS_ONE_TO_ONE ? Math.max(0, TABLES.length - countOf('F')) : null;
            if(IS_ONE_TO_ONE && freeM === 0 && freeF === 0){
                await salert({ text: '1:1 은 테이블당 남/여 1명씩인데 남은 자리가 없습니다. 테이블을 늘리거나 명단을 정리해 주세요.', cancel: false });
                return;
            }

            var defM     = IS_ONE_TO_ONE ? freeM : Math.max(1, TABLES.length * 3);
            var defF     = IS_ONE_TO_ONE ? freeF : Math.max(1, TABLES.length * 3);
            var numInput = function(id, label, color, value){
                return '<div style="flex:1;text-align:left;">'
                     +   '<label for="' + id + '" style="font-size:0.85rem;font-weight:700;color:' + color + ';display:block;margin-bottom:4px;">' + label + '</label>'
                     +   '<input id="' + id + '" type="number" class="swal2-input" value="' + value + '" min="0" max="100" inputmode="numeric" style="width:100%;margin:0;box-sizing:border-box;">'
                     + '</div>';
            };
            var seatInfo = IS_ONE_TO_ONE
                ? '<div class="small mt-2" style="color:#b45309;">1:1 남은 자리: 남 ' + freeM + '명 / 여 ' + freeF + '명 (테이블 ' + TABLES.length + '개)</div>'
                : '';
            var ans = await Swal.fire({
                title: '더미 원스텝',
                html: '<div style="text-align:left;font-size:.88rem;color:#475569;margin-bottom:8px;">① 더미 명단 추가 → ② 더미 체크인 → ③ 더미 입장등록을 한 번에 진행해요.</div>'
                    + '<div style="display:flex;gap:10px;">' + numInput('swal-os-m', '👨 남성', '#1d4ed8', defM) + numInput('swal-os-f', '👩 여성', '#be185d', defF) + '</div>'
                    + seatInfo
                    + '<div class="text-secondary small mt-2">이미 있는 미도착 인원도 함께 체크인·입장등록돼요. (개발용)</div>',
                showCancelButton: true, reverseButtons: true, focusConfirm: true,
                confirmButtonText: '시작', cancelButtonText: '취소',
                confirmButtonColor: '#3085d6', cancelButtonColor: '#d33',
                preConfirm: function(){
                    var m = parseInt(document.getElementById('swal-os-m').value || '0', 10);
                    var f = parseInt(document.getElementById('swal-os-f').value || '0', 10);
                    if(isNaN(m) || isNaN(f) || m < 0 || f < 0 || m > 100 || f > 100){
                        Swal.showValidationMessage('0~100 사이 숫자로 입력해 주세요.');
                        return false;
                    }
                    if(m + f === 0){
                        Swal.showValidationMessage('1명 이상 입력해 주세요.');
                        return false;
                    }
                    if(IS_ONE_TO_ONE && (m > freeM || f > freeF)){
                        Swal.showValidationMessage('1:1 남은 자리를 넘었어요. (남 최대 ' + freeM + '명 / 여 최대 ' + freeF + '명)');
                        return false;
                    }
                    return { male: m, female: f };
                }
            });
            if(!ans.isConfirmed || !ans.value){ return; }

            var $btn     = $(this);
            var original = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span class="os-step">① 명단 추가 중…</span>');
            var setStep  = function(t){ $btn.find('.os-step').text(t); };
            var steps    = [];
            var warnings = []; // 단계는 성공했지만 일부가 처리되지 않은 경우
            var result   = null; // 마지막에 보여줄 결과 팝업 설정

            // 이름 목록 문구 (10명까지만 나열)
            var namesText = function(list){
                list = list || [];
                if(!list.length){ return ''; }
                var shown = list.slice(0, 10).join(', ');
                return ' (' + shown + (list.length > 10 ? ' 외 ' + (list.length - 10) + '명' : '') + ')';
            };
            var listHtml  = function(items){
                return items.map(function(t){ return esc(t); }).join('<br>');
            };

            try {
                var r1 = await $.ajax($.extend({ url: devRosterUrl, type: 'POST', data: ans.value }, QUIET_AJAX));
                steps.push('① 명단 추가: ' + (r1?.msg || '완료'));

                setStep('② 체크인 중…');
                var r2 = await $.ajax($.extend({ url: devCheckInUrl, type: 'POST' }, QUIET_AJAX));
                steps.push('② 체크인: ' + (r2?.msg || '완료'));
                if((r2?.skipped ?? 0) > 0){
                    warnings.push('남은 자리가 없어 ' + r2.skipped + '명은 체크인되지 않았어요. 번호표 미배정 · 입장등록 안 됨' + namesText(r2?.skipped_names));
                }

                setStep('③ 입장등록 중…');
                var r3 = await $.ajax($.extend({ url: devSeedUrl, type: 'POST' }, QUIET_AJAX));
                steps.push('③ 입장등록: ' + (r3?.msg || ('생성 ' + (r3?.created ?? 0) + '건')));
                if((r3?.no_seat ?? 0) > 0){
                    warnings.push('앉을 테이블이 없어 ' + r3.no_seat + '명은 입장등록되지 않았어요' + namesText(r3?.no_seat_names));
                }

                result = warnings.length
                    ? {
                        icon: 'warning', title: '원스텝 완료 (일부 미처리)',
                        html: '<div style="text-align:left;line-height:1.8;">' + listHtml(steps)
                            + '<div style="margin-top:10px;padding:8px 10px;border-radius:8px;background:#fff7ed;color:#9a3412;">'
                            + warnings.map(function(t){ return '⚠️ ' + esc(t); }).join('<br>') + '</div></div>',
                        confirmButtonText: '확인', confirmButtonColor: '#3085d6'
                    }
                    : {
                        icon: 'success', title: '원스텝 완료',
                        html: '<div style="text-align:left;line-height:1.8;">' + listHtml(steps) + '</div>',
                        confirmButtonText: '확인', confirmButtonColor: '#3085d6'
                    };
            } catch(xhr) {
                result = {
                    icon: 'error', title: '원스텝 중단',
                    html: '<div style="text-align:left;line-height:1.8;">' + listHtml(steps)
                        + (steps.length ? '<br>' : '') + '<b>실패: </b>' + esc(xhr?.responseJSON?.error?.message ?? xhr?.responseJSON?.msg ?? '오류가 발생했습니다.') + '</div>',
                    confirmButtonText: '확인', confirmButtonColor: '#3085d6'
                };
            }

            $btn.prop('disabled', false).html(original);

            // 세 단계와 목록 재조회 모두 전역 로딩 팝업 없이 처리하고(깜빡임 방지), 끝난 뒤 결과 팝업을 한 번만 보여준다.
            try { await load(true); } catch(e) { /* 목록 갱신 실패는 결과 팝업과 무관 */ }
            Swal.fire(result);
        });

        // [개발용] 더미 체크인: 미도착 전원을 번호표·테이블 자동으로 체크인한다.
        $('#checkinDevCheckInBtn').on('click', async function(){
            var outCnt = rosters.filter(function(r){ return !r.checked_in; }).length;
            if(outCnt === 0){
                await salert({ text: '미도착인 사람이 없습니다.', cancel: false });
                return;
            }
            if(!TABLES.length){
                await salert({ text: '테이블이 없습니다. 행사 상세에서 테이블을 먼저 추가해 주세요.', cancel: false });
                return;
            }
            var ok = await Swal.fire({
                icon: 'question',
                title: '더미 체크인',
                html: '미도착 <b>' + outCnt + '명</b>을 번호표·테이블 자동으로 체크인할까요?'
                    + '<div class="text-secondary small mt-1">' + (IS_ONE_TO_ONE ? '1:1: 1번 테이블부터 차례대로' : '와인파티: 성비가 고르게') + ' 배치돼요. (개발용)</div>',
                showCancelButton: true, reverseButtons: true,
                confirmButtonText: '체크인', cancelButtonText: '취소',
                confirmButtonColor: '#3085d6', cancelButtonColor: '#d33'
            });
            if(!ok.isConfirmed){ return; }

            var $btn = $(this);
            var original = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>');
            $.ajax({
                url: devCheckInUrl, type: 'POST',
                success: function(res){
                    // 남은 자리가 없어 체크인되지 않은 사람이 있으면 경고로 알린다. (번호표 미배정 → 입장등록도 안 됨)
                    Swal.fire({
                        icon: (res?.skipped ?? 0) > 0 ? 'warning' : 'success',
                        text: res?.msg || '체크인했습니다.',
                        confirmButtonText: '확인', confirmButtonColor: '#3085d6'
                    });
                    load();
                },
                error: function(xhr){ showError(xhr, '더미 체크인에 실패했습니다.'); }
            }).always(function(){
                $btn.prop('disabled', false).html(original);
            });
        });

        function showError(xhr, fallback){
            return Swal.fire({
                icon: 'error', text: xhr?.responseJSON?.error?.message ?? fallback,
                confirmButtonText: '확인', confirmButtonColor: '#3085d6'
            });
        }

        // 테이블 선택 드롭다운 HTML (현재 성비를 옵션에 함께 표기)
        //  - 1:1 소개팅은 테이블당 같은 성별 1명 제약 → 체크인하는 사람의 성별이 이미 찬 테이블은 숨긴다.
        function tableSelectHtml(selectedId, gender){
            if(!TABLES.length){ return ''; }
            var ratioByNo = {};
            tableRatios.forEach(function(r){ ratioByNo[r.table_no] = r; });
            var opts = ['<option value="">— 테이블을 선택하세요 —</option>'];
            TABLES.forEach(function(t){
                var r = ratioByNo[t.table_no];
                var isSelected = (String(selectedId||'') === String(t.id));
                // 1:1: 같은 성별이 이미 앉은 테이블은 숨긴다. (단, 지금 이 사람이 이미 지정된 자리는 유지)
                if(IS_ONE_TO_ONE && !isSelected && r){
                    var sameGenderCount = (gender === 'F') ? (r.female||0) : (r.male||0);
                    if(sameGenderCount >= 1){ return; }
                }
                var ratioText = r ? ' (남' + (r.male||0) + '·여' + (r.female||0) + ')' : '';
                var sel = isSelected ? ' selected' : '';
                opts.push('<option value="' + t.id + '"' + sel + '>' + t.table_no + '번 테이블' + ratioText + '</option>');
            });
            return '<div style="margin-top:12px;text-align:left;">'
                 +   '<label style="font-size:0.85rem;color:#475569;font-weight:700;display:block;margin-bottom:4px;">앉을 테이블</label>'
                 +   '<select id="swal-table-select" class="swal2-select" style="width:100%;margin:0;">' + opts.join('') + '</select>'
                 + '</div>';
        }

        // 체크인 모달에서 미리 선택해 둘 테이블 (관리자가 바꿀 수 있음)
        //  - 1:1 : 같은 성별이 아직 없는 테이블 중 번호가 가장 작은 곳 (차례대로 채움)
        //  - 와인 : 같은 성별 인원이 가장 적은 테이블 (동률이면 전체 인원 적은 곳 → 번호 작은 곳) → 성비가 고르게 맞춰짐
        function defaultTableId(gender){
            if(!TABLES.length){ return ''; }
            var ratioByNo = {};
            tableRatios.forEach(function(r){ ratioByNo[r.table_no] = r; });
            var isF = (gender === 'F');
            var list = TABLES.map(function(t){
                var r = ratioByNo[t.table_no] || {};
                return { id: t.id, no: +t.table_no, same: (isF ? r.female : r.male) || 0, total: r.total || 0 };
            });
            if(IS_ONE_TO_ONE){
                list = list.filter(function(x){ return x.same === 0; });
                list.sort(function(a, b){ return a.no - b.no; });
            } else {
                list.sort(function(a, b){ return (a.same - b.same) || (a.total - b.total) || (a.no - b.no); });
            }
            return list.length ? list[0].id : '';
        }

        // 체크인 모달 상단에 보여줄 성별 뱃지
        function genderBadgeHtml(gender){
            if(!gender){ return ''; }
            var isF = (gender === 'F');
            return '<div style="margin-bottom:6px;">'
                 +   '<span style="display:inline-block;background:' + (isF ? '#fce7f3' : '#dbeafe') + ';color:' + (isF ? '#be185d' : '#1d4ed8') + ';'
                 +     'font-weight:800;font-size:1rem;padding:5px 14px;border-radius:999px;">'
                 +     (isF ? '👩 여성' : '👨 남성')
                 +   '</span>'
                 + '</div>';
        }

        // 번호표 입력창(숫자) + 테이블 선택. 빈 값 허용 여부와 안내 문구는 호출하는 쪽에서 정한다.
        //  결과값(isConfirmed 시 .value): { ticket: string, tableId: string }
        function askTicket(opts){
            return Swal.fire({
                title: opts.title,
                html: genderBadgeHtml(opts.gender)
                    + (opts.html || '')
                    + '<div style="margin-top:8px;text-align:left;">'
                    +   '<label style="font-size:0.85rem;color:#475569;font-weight:700;display:block;margin-bottom:4px;">'
                    +     '번호표' + (opts.hint ? ' <span style="font-weight:400;color:#64748b;">· ' + opts.hint + '</span>' : '')
                    +   '</label>'
                    +   '<input id="swal-ticket" type="number" class="swal2-input" placeholder="' + (opts.placeholder || '번호 입력') + '" '
                    +     'value="' + (opts.value || '') + '" min="1" max="' + TICKET_MAX + '" step="1" inputmode="numeric" '
                    +     'style="width:100%;margin:0;box-sizing:border-box;">'
                    + '</div>'
                    + tableSelectHtml(opts.tableId, opts.gender)
                    + ratioModalHtml(),
                focusConfirm: true,
                showCancelButton: true,
                reverseButtons: true,
                confirmButtonText: opts.confirmText,
                cancelButtonText: '취소',
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                preConfirm: function(){
                    var ticket = (document.getElementById('swal-ticket')?.value || '').trim();
                    var tableEl = document.getElementById('swal-table-select');
                    var tableId = tableEl ? (tableEl.value || '') : '';
                    if(ticket === '' && !opts.allowEmpty){
                        Swal.showValidationMessage('번호표를 입력해 주세요.');
                        return false;
                    }
                    if(ticket !== '' && (!/^\d+$/.test(ticket) || +ticket < 1 || +ticket > TICKET_MAX)){
                        Swal.showValidationMessage('1~' + TICKET_MAX + ' 사이 숫자로 입력해 주세요.');
                        return false;
                    }
                    // 체크인 시에는 테이블 지정이 필수.
                    if(opts.requireTable && tableId === ''){
                        Swal.showValidationMessage('앉을 테이블을 선택해 주세요.');
                        return false;
                    }
                    return { ticket: ticket, tableId: tableId };
                }
            });
        }

        // 서버에 체크인/취소 요청. ticket 이 있으면 수동(1순위), 없으면 자동 배정(2순위). tableId 선택 지정.
        function sendCheckIn(id, ticket, tableId){
            var $row = $(`.checkin-row[data-id="${id}"]`);
            $row.css('opacity', 0.6);
            var payload = {};
            if(ticket){ payload.ticket_no = ticket; }
            if(tableId){ payload.rotation_table_id = tableId; }
            $.ajax({
                url: checkInTpl.replace('__RID__', id), type: 'PATCH',
                data: payload,
                success: function(res){
                    var r = findRoster(id);
                    if(r && res){
                        r.checked_in = !!res.checked_in;
                        r.checked_in_at = res.checked_in_at || null;
                        r.ticket_no = (res.ticket_no == null) ? null : res.ticket_no;
                        r.rotation_table_id = (res.rotation_table_id == null) ? null : res.rotation_table_id;
                        // 번호표가 새로 배정/회수되면 입장등록 여부는 서버 기준으로 다시 확인된다.
                        r.registered = false;
                        r.registered_at = null;
                    }
                    render();
                    load();  // 성비(테이블별) 즉시 갱신
                    if(r && res && res.checked_in){
                        var how = { manual: '직접 입력', auto: '자동 배정', existing: '기존 번호 유지' }[res.assigned] || '';
                        var tableNo = r.rotation_table_id ? tableNoById(r.rotation_table_id) : null;
                        var nm = esc(r.name || '닉네임 없음');
                        Swal.fire({
                            icon: 'success',
                            title: nm + ' 님 안내',
                            html:
                                '<div style="font-size:1.05rem;line-height:1.7;margin-top:4px;">'
                              +   '<div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">'
                              +     '<span style="background:#dbeafe;color:#1d4ed8;font-weight:800;font-size:1.35rem;padding:8px 16px;border-radius:12px;">🎫 ' + res.ticket_no + '번 번호표</span>'
                              +     (tableNo ? '<span style="background:#e0f2fe;color:#0369a1;font-weight:800;font-size:1.35rem;padding:8px 16px;border-radius:12px;">🪑 ' + tableNo + '번 테이블</span>' : '')
                              +   '</div>'
                              +   '<div style="margin-top:12px;font-weight:800;font-size:1.15rem;color:#be185d;">위 자리로 안내해 주세요!</div>'
                              +   (how ? '<div class="text-secondary small mt-2">(번호표 ' + how + ')</div>' : '')
                              + '</div>',
                            confirmButtonText: '확인했어요', confirmButtonColor: '#3085d6',
                            allowOutsideClick: false
                        });
                    }
                },
                error: function(xhr){
                    $row.css('opacity', 1);
                    showError(xhr, '오류가 발생했습니다.');
                }
            });
        }

        // 테이블 id → 번호
        function tableNoById(id){
            var t = TABLES.find(function(x){ return String(x.id) === String(id); });
            return t ? t.table_no : '';
        }

        // 행 탭: 미도착이면 번호표 입력(비우면 자동) 후 체크인, 체크인 상태면 확인 후 취소(번호표 회수)
        async function toggle(id){
            if(IS_CLOSED){ return; } // 종료된 행사는 체크인 처리하지 않는다.
            var r = findRoster(id);
            if(!r){ return; }
            var nick = r.name || '닉네임 없음';

            if(r.checked_in){
                // 이미 그 번호표로 입장등록했다면 취소할 수 없다. 안내 없이 아무 동작도 하지 않는다.
                if(r.registered){ return; }
                // 이탈 처리된 사람은 체크인 취소 대신 "이탈 원복" 버튼으로만 되돌린다.
                if(!r.ticket_no && r.can_restore){ return; }
                var cancel = await Swal.fire({
                    icon: 'warning',
                    title: '체크인 취소',
                    html: '<b>' + esc(nick) + '</b> 님의 체크인을 취소하고<br>번호표(' + genderText(r.gender) + ' ' + (r.ticket_no || '-') + '번)를 회수할까요?',
                    showCancelButton: true, reverseButtons: true,
                    confirmButtonText: '취소하기', cancelButtonText: '닫기',
                    confirmButtonColor: '#d33', cancelButtonColor: '#6c757d'
                });
                if(cancel.isConfirmed){ sendCheckIn(id, null); }
                return;
            }

            var hint = nextTicketHint(r.gender);
            var ans = await askTicket({
                title: esc(nick) + ' 체크인',
                hint: '비우면 자동 배정 <b style="color:#2563eb;">(예상 ' + hint + '번)</b>',
                placeholder: '비우면 자동',
                confirmText: '체크인',
                allowEmpty: true,
                requireTable: true,
                gender: r.gender,
                tableId: r.rotation_table_id || defaultTableId(r.gender)
            });
            if(!ans.isConfirmed || !ans.value){ return; }
            var manual = (ans.value.ticket == null ? '' : String(ans.value.ticket)).trim();
            var tableId = ans.value.tableId || null;
            sendCheckIn(id, manual === '' ? null : parseInt(manual, 10), tableId);
        }

        // 관리자 번호표 변경 (입장등록 전인 사람만. 입장등록을 마친 사람은 버튼이 숨겨진다.)
        async function changeTicket(id){
            var r = findRoster(id);
            if(!r || !r.ticket_no || r.registered){ return; }
            var ans = await askTicket({
                title: esc(r.name || '닉네임 없음') + ' 번호 · 테이블 변경',
                hint: genderText(r.gender) + ' · 현재 ' + r.ticket_no + '번',
                value: r.ticket_no,
                gender: r.gender,
                tableId: r.rotation_table_id || '',
                confirmText: '변경',
                allowEmpty: false
            });
            if(!ans.isConfirmed || !ans.value){ return; }
            var next = parseInt(String(ans.value.ticket || '').trim(), 10);
            if(!next){ return; }
            var nextTable = ans.value.tableId || '';
            // 번호·테이블 둘 다 그대로면 알려만 준다. (예전엔 아무 반응 없이 닫혀 '작동 안 함'처럼 보였음)
            if(next === +r.ticket_no && String(nextTable) === String(r.rotation_table_id || '')){
                Swal.fire({ icon: 'info', text: '변경된 내용이 없어요.', timer: 1800, showConfirmButton: false });
                return;
            }

            var payload = { ticket_no: next };
            if(nextTable){ payload.rotation_table_id = nextTable; }

            $.ajax({
                url: ticketTpl.replace('__RID__', id), type: 'PATCH', data: payload,
                success: function(res){
                    r.ticket_no = (res && res.ticket_no) ? res.ticket_no : next;
                    if(res && res.rotation_table_id !== undefined){ r.rotation_table_id = res.rotation_table_id; }
                    render();
                    load();  // 테이블별 성비 갱신
                    Swal.fire({ icon: 'success', text: res?.msg || '변경했습니다.', timer: 2500, showConfirmButton: false });
                },
                error: function(xhr){ showError(xhr, '번호표를 변경하지 못했습니다.'); }
            });
        }

        // 탭/클릭 토글 (두 리스트 + 미지정 공통, 이벤트 위임)
        $(document).on('click', '.checkin-row', function(){
            toggle($(this).data('id'));
        });
        // 키보드 접근성: Enter/Space 로 토글
        $(document).on('keydown', '.checkin-row', function(e){
            if(e.target !== this){ return; } // 안쪽 버튼의 키 입력은 무시
            if(e.key === 'Enter' || e.key === ' ' || e.keyCode === 13 || e.keyCode === 32){
                e.preventDefault();
                toggle($(this).data('id'));
            }
        });

        // 번호 변경 버튼 (행 토글로 전파되지 않도록 stopPropagation)
        $(document).on('click', '.btn-checkin-ticket', function(e){
            e.stopPropagation();
            changeTicket($(this).data('id'));
        });
        $(document).on('keydown', '.btn-checkin-ticket', function(e){
            if(e.key === 'Enter' || e.key === ' ' || e.keyCode === 13 || e.keyCode === 32){
                e.stopPropagation();
            }
        });

        // 명단 삭제 (행 토글로 전파되지 않도록 stopPropagation)
        function removeRoster(id){
            $.ajax({
                url: deleteUrl, type: 'DELETE', data: { ids: [id] },
                success: function(res){
                    if(res && res.status === 200){
                        rosters = rosters.filter(function(x){ return String(x.id) !== String(id); });
                        render();
                    } else {
                        alert(res?.msg || '삭제에 실패했습니다.');
                    }
                },
                error: function(xhr){
                    alert(xhr?.responseJSON?.error?.message ?? '오류가 발생했습니다.');
                },
                complete: function(){ load(); }
            });
        }
        $(document).on('click', '.btn-checkin-del', async function(e){
            e.stopPropagation(); // 행 체크인 토글로 번지지 않게
            var id = $(this).data('id');
            var nm = $(this).data('name') || '';
            if(await salert({text: `'${nm}' 을(를) 명단에서 삭제하시겠습니까?`})){
                removeRoster(id);
            }
        });
        // 삭제 버튼에서 Enter/Space 가 행 토글로 번지지 않게
        $(document).on('keydown', '.btn-checkin-del', function(e){
            if(e.key === 'Enter' || e.key === ' ' || e.keyCode === 13 || e.keyCode === 32){
                e.stopPropagation();
            }
        });

        // 검색 (즉시 필터)
        $('#checkinSearch').on('input', render);

        // 환불·이탈 처리: 환불 비율을 고르면 페이백 입금 완료 + 좌석·번호표 해제를 한 번에 한다.
        $(document).on('click', '.btn-checkin-leave', async function(e){
            e.stopPropagation(); // 행 체크인 토글로 번지지 않게
            var id = $(this).data('id');
            var nm = $(this).data('name') || '';
            var ans = await Swal.fire({
                title: `'${nm}' 환불·이탈 처리`,
                html: '환불은 현금으로 직접 준 것으로 보고 <b>입금 완료</b>로 기록합니다. 좌석과 번호표가 해제되며, 메시지·투표 기록은 남습니다.',
                input: 'radio',
                inputOptions: { '80': '환불 80%', '100': '환불 100%', '': '환불 없이 이탈만' },
                inputValue: '80',
                showCancelButton: true,
                confirmButtonText: '처리',
                cancelButtonText: '취소'
            });
            if(!ans.isConfirmed){ return; }
            $.ajax({
                url: leaveTpl.replace('__RID__', id), type: 'POST', data: { refund_rate: ans.value },
                success: function(res){
                    alert(res?.msg);
                    load();
                },
                error: function(xhr){ alert(xhr?.responseJSON?.error?.message ?? '오류가 발생했습니다.'); }
            });
        });
        $(document).on('keydown', '.btn-checkin-leave', function(e){
            if(e.key === 'Enter' || e.key === ' ' || e.keyCode === 13 || e.keyCode === 32){
                e.stopPropagation();
            }
        });

        // 이탈 원복: 환불 입금 완료를 취소하고 번호표·테이블·좌석을 이탈 전으로 되돌린다.
        $(document).on('click', '.btn-checkin-restore', async function(e){
            e.stopPropagation();
            var id = $(this).data('id');
            var nm = $(this).data('name') || '';
            if(!(await salert({html: `'${esc(nm)}' 님의 이탈 처리를 원복할까요?<br><small class="text-secondary">환불 입금 완료가 취소되고, 번호표·테이블·좌석이 이탈 전으로 돌아갑니다.</small>`}))){ return; }
            $.ajax({
                url: restoreTpl.replace('__RID__', id), type: 'POST',
                success: function(res){
                    alert(res?.msg);
                    load();
                },
                error: function(xhr){ alert(xhr?.responseJSON?.error?.message ?? '오류가 발생했습니다.'); }
            });
        });
        $(document).on('keydown', '.btn-checkin-restore', function(e){
            if(e.key === 'Enter' || e.key === ' ' || e.keyCode === 13 || e.keyCode === 32){
                e.stopPropagation();
            }
        });

        // 추가 폼: 무료면 페이백을 "없음"으로 고정하고, 페이백을 고르면 계좌 칸을 보인다.
        // 계좌이체면 페이백 칸을 숨기고 받은 금액 칸을 보인다.
        function syncAddPayback(){
            var payType    = $('input[name="addPayType"]:checked').val();
            var isTransfer = payType === 'T';
            var noPayback  = payType === 'F' || isTransfer;
            if(noPayback){ $('#addPaybackNone').prop('checked', true); }
            $('input[name="addPaybackRate"]').not('#addPaybackNone').prop('disabled', noPayback);
            $('.ck-add-payback').toggle(!isTransfer);
            $('.ck-add-transfer').toggle(isTransfer);
            $('.ck-add-account').toggle(!noPayback && !!$('input[name="addPaybackRate"]:checked').val());
        }
        $(document).on('input', '#addPaidAmount, #swal-p-paid', function(){ this.value = moneyText(this.value); });
        $('input[name="addPayType"], input[name="addPaybackRate"]').on('change', syncAddPayback);
        syncAddPayback();

        // 명단 1명 추가 (닉네임/플랫폼/성별)
        $('#checkinAddBtn').on('click', async function(){
            var name     = ($('#addName').val() || '').trim();
            var platform = $('input[name="addPlatform"]:checked').val();
            var gender   = $('input[name="addGender"]:checked').val() || 'M';
            var payType  = $('input[name="addPayType"]:checked').val() || 'N';
            var pbRate   = $('input[name="addPaybackRate"]:checked').val() || '';
            var height    = ($('#addHeight').val() || '').trim();
            var birthYear = ($('#addBirthYear').val() || '').trim();
            var job       = ($('#addJob').val() || '').trim();
            var merit     = ($('#addMerit').val() || '').trim();
            if(!name){ await salert({text: '닉네임을 입력해주세요.', cancel: false}); return; }
            if(!birthYear){ await salert({text: '년생을 입력해주세요. (예: 97)', cancel: false}); $('#addBirthYear').focus(); return; }
            if(!height){ await salert({text: '키를 입력해주세요.', cancel: false}); $('#addHeight').focus(); return; }
            if(!job){ await salert({text: '직업을 입력해주세요.', cancel: false}); $('#addJob').focus(); return; }
            if(!merit){ await salert({text: '장점을 입력해주세요.', cancel: false}); $('#addMerit').focus(); return; }
            var paidAmount = ($('#addPaidAmount').val() || '').replace(/\D/g, '');
            if(payType === 'T' && !paidAmount){ await salert({text: '계좌이체로 받은 결제 금액을 입력해주세요.', cancel: false}); $('#addPaidAmount').focus(); return; }
            $.ajax({
                url: addUrl, type: 'POST',
                data: $.extend(
                    { name: name, platform: platform, gender: gender, pay_type: payType, height: height, birth_year: birthYear, job: job, merit: merit },
                    // 페이백을 고른 경우에만 비율·계좌를 함께 보낸다. (금액은 서버가 참가비로 계산)
                    pbRate ? { payback_rate: pbRate, bank_name: $('#addBank').val() || '', account_number: ($('#addAccount').val() || '').trim(), account_holder: ($('#addHolder').val() || '').trim() } : {},
                    // 계좌이체는 받은 금액을 함께 보낸다.
                    payType === 'T' ? { paid_amount: paidAmount } : {}
                ),
                success: function(res){
                    alert(res?.msg);
                    if(res?.status === 200){
                        // 연속 입력 편의: 닉네임·프로필만 비우고 플랫폼/성별/결제 유형 선택은 유지한다.
                        $('#addHeight, #addBirthYear, #addJob, #addMerit, #addAccount, #addHolder, #addPaidAmount').val('');
                        $('#addBank').val('');
                        $('#addName').val('').focus();
                        load();
                    }
                },
                error: function(xhr){ alert(xhr?.responseJSON?.error?.message ?? '오류가 발생했습니다.'); }
            });
        });

        // 키·년생은 텍스트 입력칸(한글 입력기 전환 문제 방지)이므로 숫자 외 문자는 바로 걸러낸다.
        $(document).on('input', '#addHeight, #addBirthYear, #swal-p-height, #swal-p-birth', function(){
            var cleaned = this.value.replace(/\D/g, '');
            if(cleaned !== this.value){ this.value = cleaned; }
        });

        // 닉네임·프로필 입력창에서 Enter 로 바로 추가
        $('#addName, #addHeight, #addBirthYear, #addJob, #addMerit, #addPaidAmount').on('keydown', function(e){
            if(e.key === 'Enter'){ e.preventDefault(); $('#checkinAddBtn').trigger('click'); }
        });

        // 모바일 체크인/취소 버튼 — 행 클릭과 같은 동작. 행 토글로 중복 번지지 않게 전파를 막는다.
        $(document).on('click', '.btn-checkin-toggle', function(e){
            e.stopPropagation();
            toggle($(this).data('id'));
        });
        $(document).on('keydown', '.btn-checkin-toggle', function(e){
            if(e.key === 'Enter' || e.key === ' ' || e.keyCode === 13 || e.keyCode === 32){
                e.stopPropagation();
            }
        });

        // 회원 상세보기 (입장등록 완료자) — 행 토글로 번지지 않게 전파를 막는다.
        $(document).on('click', '.btn-checkin-member', function(e){
            e.stopPropagation();
            var r = findRoster($(this).data('id'));
            if(r && r.member){ MemberDetailModal.open(r.member); }
        });
        $(document).on('keydown', '.btn-checkin-member', function(e){
            if(e.key === 'Enter' || e.key === ' ' || e.keyCode === 13 || e.keyCode === 32){
                e.stopPropagation();
            }
        });

        // 프로필(닉네임·플랫폼·키·년생·직업·장점) 입력/수정
        $(document).on('click', '.btn-checkin-profile', async function(e){
            e.stopPropagation(); // 행 체크인 토글로 번지지 않게
            var id = $(this).data('id');
            var r  = rosters.find(function(x){ return x.id === id; });
            if(!r){ return; }
            var field = function(fid, label, type, val, ph, extra){
                return '<div style="margin-top:8px;text-align:left;">'
                    + '<label for="' + fid + '" style="font-size:0.85rem;color:#475569;font-weight:700;display:block;margin-bottom:4px;">' + label + '</label>'
                    + '<input id="' + fid + '" type="' + type + '" class="swal2-input" value="' + esc(val) + '" placeholder="' + ph + '" ' + (extra || '')
                    + ' style="width:100%;margin:0;box-sizing:border-box;"></div>';
            };
            // 신청 플랫폼 선택 (입장등록한 회원이 있으면 서버가 회원 플랫폼도 함께 맞춘다)
            var platformField = '<div style="margin-top:8px;text-align:left;">'
                + '<label for="swal-p-platform" style="font-size:0.85rem;color:#475569;font-weight:700;display:block;margin-bottom:4px;">플랫폼 *</label>'
                + '<select id="swal-p-platform" class="swal2-select" style="width:100%;margin:0;box-sizing:border-box;">'
                + Object.keys(PLATFORM_LABEL).map(function(pid){
                    return '<option value="' + esc(pid) + '"' + (r.platform === pid ? ' selected' : '') + '>' + esc(PLATFORM_LABEL[pid]) + '</option>';
                }).join('')
                + '</select></div>';
            // 결제 유형 (페이백 대상은 무료 불가, 페이백 입금 완료면 변경 불가 — 서버가 막고 안내한다)
            var payTypeField = '<div style="margin-top:8px;text-align:left;">'
                + '<label for="swal-p-paytype" style="font-size:0.85rem;color:#475569;font-weight:700;display:block;margin-bottom:4px;">결제 유형</label>'
                + '<select id="swal-p-paytype" class="swal2-select" style="width:100%;margin:0;box-sizing:border-box;">'
                + Object.keys(PAY_TYPE_LABEL).map(function(k){
                    return '<option value="' + esc(k) + '"' + ((r.pay_type || 'N') === k ? ' selected' : '') + '>' + esc(PAY_TYPE_LABEL[k]) + '</option>';
                }).join('')
                + '</select></div>';
            if(r.payback && r.payback.done){
                payTypeField = payTypeField.replace('<select id="swal-p-paytype"', '<select id="swal-p-paytype" disabled');
            }
            // 페이백 (없음 / 80% / 100%) + 계좌. 입금 완료면 비율·결제 유형은 잠기고 계좌만 고칠 수 있다.
            var pb     = r.payback || null;
            var pbDone = !!(pb && pb.done);
            var sel = function(id, options, value, disabled){
                return '<select id="' + id + '" class="swal2-select" style="width:100%;margin:0;box-sizing:border-box;"' + (disabled ? ' disabled' : '') + '>'
                    + options.map(function(o){ return '<option value="' + esc(o[0]) + '"' + (String(o[0]) === String(value) ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; }).join('')
                    + '</select>';
            };
            var lbl = function(forId, text){ return '<label for="' + forId + '" style="font-size:0.85rem;color:#475569;font-weight:700;display:block;margin-bottom:4px;">' + text + '</label>'; };
            var rateOpts = [['', '없음']].concat(Object.keys(RATE_LABEL).sort(function(a, b){ return a - b; }).map(function(k){ return [k, RATE_LABEL[k]]; }));
            var bankOpts = [['', '선택 안 함']].concat(BANKS.map(function(b){ return [b, b]; }));
            var paybackField = '<div style="margin-top:8px;text-align:left;">' + lbl('swal-p-pbrate', '페이백') + sel('swal-p-pbrate', rateOpts, pb ? pb.rate : '', pbDone)
                + (pb ? '<div style="font-size:.8rem;color:' + (pbDone ? '#2b8a3e' : '#d9480f') + ';margin-top:4px;font-weight:700;">현재 ' + Number(pb.amount || 0).toLocaleString('ko-KR') + '원 · ' + (pbDone ? '입금 완료 (비율·결제 유형 잠김)' : '입금 대기') + '</div>' : '')
                + '<div id="swal-p-pbwarn" style="display:none;font-size:.8rem;color:#d63939;margin-top:4px;font-weight:700;">저장하면 페이백 정보(계좌 포함)가 지워져요.</div>'
                + '</div>'
                + '<div id="swal-p-account" style="text-align:left;">'
                +   '<div style="display:grid;grid-template-columns:1fr 1fr;gap:0 8px;">'
                +     '<div style="margin-top:8px;">' + lbl('swal-p-bank', '은행') + sel('swal-p-bank', bankOpts, pb ? (pb.bank_name || '') : '', false) + '</div>'
                +     field('swal-p-holder', '예금주', 'text', pb ? (pb.account_holder || '') : '', '예: 홍길동', 'maxlength="30"')
                +   '</div>'
                +   field('swal-p-account-no', '계좌번호', 'text', pb ? (pb.account_number || '') : '', '숫자와 - 만', 'maxlength="30" inputmode="numeric"')
                + '</div>';
            // 계좌이체 금액 (결제 유형이 계좌이체일 때만 보인다)
            var paidField = '<div id="swal-p-paid-wrap">' + field('swal-p-paid', '결제 금액 (원) *', 'text', moneyText(r.paid_amount), '예: 30,000', 'maxlength="12" inputmode="numeric"') + '</div>';
            var res = await Swal.fire({
                title: (r.name ? esc(r.name) : '닉네임 없음') + ' 프로필',
                html: field('swal-p-name', '닉네임 *', 'text', r.name || '', '플랫폼에 등록된 닉네임', 'maxlength="50" autocomplete="off"')
                    + platformField
                    + payTypeField
                    + paidField
                    + '<div id="swal-p-payback-wrap">' + paybackField + '</div>'
                    + field('swal-p-height', '키 (cm) *', 'text', r.height || '', '175', 'maxlength="3" inputmode="numeric" pattern="[0-9]*"')
                    + field('swal-p-birth', '년생 (2자리 가능) *', 'text', r.birth_year ? String(r.birth_year).slice(-2) : '', '97', 'maxlength="4" inputmode="numeric" pattern="[0-9]*"')
                    + field('swal-p-job', '직업 *', 'text', r.job || '', '예: 개발자', 'maxlength="50"')
                    + field('swal-p-merit', '장점 *', 'text', r.merit || '', '예: 잘 웃고 배려심이 깊어요', 'maxlength="100"'),
                focusConfirm: true,
                showCancelButton: true,
                showCloseButton: true,
                reverseButtons: true,
                customClass: { popup: 'ck-swal', htmlContainer: 'ck-swal-body' },
                confirmButtonText: '저장',
                cancelButtonText: '취소',
                didOpen: function(){
                    // 무료면 페이백을 고를 수 없다. 단, 이미 페이백이 있으면 자동으로 지우지 않고 "없음"을 직접 고르게 한다.
                    // 페이백 "없음"이면 계좌 칸을 숨기고, 기존 페이백이 지워진다는 경고를 보인다.
                    // 계좌이체면 페이백 칸을 숨기고(페이백 없음) 금액 칸을 보인다. 기존 페이백이 있으면 서버가 거부하고 안내한다.
                    function sync(){
                        var payType    = $('#swal-p-paytype').val();
                        var isTransfer = payType === 'T';
                        var noPayback  = payType === 'F' || isTransfer;
                        if(noPayback && !pb){ $('#swal-p-pbrate').val(''); }
                        $('#swal-p-pbrate').prop('disabled', pbDone || (noPayback && !pb));
                        $('#swal-p-paid-wrap').toggle(isTransfer);
                        $('#swal-p-payback-wrap').toggle(!isTransfer || !!pb);
                        var hasRate = !!$('#swal-p-pbrate').val();
                        $('#swal-p-account').toggle(hasRate);
                        $('#swal-p-pbwarn').toggle(!!pb && !pbDone && !hasRate);
                    }
                    $('#swal-p-paytype, #swal-p-pbrate').on('change', sync);
                    sync();
                },
                preConfirm: function(){
                    var pbRate = $('#swal-p-pbrate').val() || '';
                    var v = {
                        name:         (document.getElementById('swal-p-name').value || '').trim(),
                        platform:     document.getElementById('swal-p-platform').value,
                        pay_type:     document.getElementById('swal-p-paytype').value,
                        payback_rate: pbRate,
                        height:       (document.getElementById('swal-p-height').value || '').trim(),
                        birth_year:   (document.getElementById('swal-p-birth').value || '').trim(),
                        job:          (document.getElementById('swal-p-job').value || '').trim(),
                        merit:        (document.getElementById('swal-p-merit').value || '').trim()
                    };
                    if((v.pay_type === 'F' || v.pay_type === 'T') && pbRate){
                        Swal.showValidationMessage(PAY_TYPE_LABEL[v.pay_type] + ' 참가자는 페이백을 받을 수 없어요. 페이백을 "없음"으로 바꿔 주세요.');
                        return false;
                    }
                    if(v.pay_type === 'T'){
                        v.paid_amount = ($('#swal-p-paid').val() || '').replace(/\D/g, '');
                        if(!v.paid_amount){
                            Swal.showValidationMessage('계좌이체로 받은 결제 금액을 입력해 주세요.');
                            return false;
                        }
                    }
                    if(!v.name || !v.platform || !v.height || !v.birth_year || !v.job || !v.merit){
                        Swal.showValidationMessage('닉네임, 플랫폼, 키, 년생, 직업, 장점을 모두 입력해 주세요.');
                        return false;
                    }
                    if(pbRate){
                        v.bank_name      = $('#swal-p-bank').val() || '';
                        v.account_number = ($('#swal-p-account-no').val() || '').trim();
                        v.account_holder = ($('#swal-p-holder').val() || '').trim();
                    }
                    return v;
                }
            });
            if(!res.isConfirmed){ return; }
            $.ajax({
                url: updateTpl.replace('__RID__', id), type: 'PUT', data: res.value,
                success: function(out){
                    if(out?.status !== 200){ alert(out?.msg ?? '저장하지 못했습니다.'); }
                    load();
                },
                error: function(xhr){ alert(xhr?.responseJSON?.error?.message ?? '오류가 발생했습니다.'); }
            });
        });
        $(document).on('keydown', '.btn-checkin-profile', function(e){
            if(e.key === 'Enter' || e.key === ' ' || e.keyCode === 13 || e.keyCode === 32){
                e.stopPropagation();
            }
        });

        /* =====================================================================
         * 참가자 명단 이미지 — 상세페이지의 "참가자 명단만"(2번 장)과 완전히 같은 이미지를 받는다.
         *  - 상세페이지 제작 화면을 숨김 iframe 으로 불러 이 행사의 체크인 명단을 반영(나이 어린 순 → 키 큰 순)하고,
         *    2번 장(참가자 명단)만 자동으로 다운로드한다. 같은 코드를 쓰므로 디자인·분포도가 항상 동일하다.
         * =================================================================== */
        @php
            // 상세페이지 유형: 1:1(one) → solo, 와인파티(wine) → wine
            $rosterImgType = $event->isOneToOne() ? 'solo' : 'wine';
        @endphp
        var ROSTER_IMG_URL  = {!! json_encode(route('admin.rotation.detail.index'), JSON_UNESCAPED_SLASHES) !!};
        var ROSTER_IMG_TYPE = {!! json_encode($rosterImgType) !!};
        var ROSTER_IMG_EVENTS_URL = {!! json_encode(route('admin.rotation.detail.rosterSource.events'), JSON_UNESCAPED_SLASHES) !!};

        $('#rosterImageBtn').on('click', async function(){
            var arrived = rosters.filter(function(r){ return r.checked_in; }).length;

            // 함께 넣을 행사(2열) 후보 — 체크인 명단을 불러올 수 있는 행사 목록(현재 행사 제외).
            var otherEvents = [];
            try { otherEvents = ((await $.getJSON(ROSTER_IMG_EVENTS_URL)).items || []).filter(function(ev){ return ev.id !== {{ $event->id }}; }); } catch(e){ otherEvents = []; }
            var eventOpts = '<option value="">없음 (이 행사만, 1열)</option>' + otherEvents.map(function(ev){
                return '<option value="' + ev.id + '">' + esc(ev.title) + ' · ' + esc(ev.date) + '</option>';
            }).join('');

            var pick = await Swal.fire({
                title: '참가자 명단 이미지',
                html: '<div style="text-align:left;font-size:.85rem;color:#475569;margin-bottom:6px;">상세페이지의 <b>참가자 명단</b>(2번 장) 이미지를 바로 받아요.</div>'
                    + '<div style="text-align:left;font-size:.85rem;color:#475569;font-weight:700;margin:8px 0 4px;">대상</div>'
                    + '<select id="swal-ri-scope" class="swal2-select" style="width:100%;margin:0;">'
                    +   '<option value="all">전체 신청자 (' + rosters.length + '명)</option>'
                    +   '<option value="in">체크인한 사람만 (' + arrived + '명)</option>'
                    + '</select>'
                    + '<div style="text-align:left;font-size:.85rem;color:#475569;font-weight:700;margin:12px 0 4px;">함께 넣을 행사 (2열)</div>'
                    + '<select id="swal-ri-event2" class="swal2-select" style="width:100%;margin:0;">' + eventOpts + '</select>'
                    + '<div style="text-align:left;font-size:.85rem;color:#475569;font-weight:700;margin:12px 0 4px;">나이 표기</div>'
                    + '<select id="swal-ri-age" class="swal2-select" style="width:100%;margin:0;">'
                    +   '<option value="decade" selected>30대 (기본)</option>'
                    +   '<option value="half">30대 초반 / 중반 / 후반</option>'
                    +   '<option value="year">97년생</option>'
                    + '</select>'
                    + '<div style="text-align:left;font-size:.85rem;color:#475569;font-weight:700;margin:14px 0 4px;">모집중 자리</div>'
                    + '<div id="swal-ri-recruit-msg" style="text-align:left;font-size:.84rem;color:#64748b;line-height:1.5;margin-bottom:4px;"></div>'
                    + '<div id="swal-ri-recruit-box" style="text-align:left;">'
                    +   '<label style="display:flex;align-items:center;gap:8px;margin:6px 0;font-size:.92rem;font-weight:700;color:#374151;cursor:pointer;"><input type="radio" name="swal-ri-extra" value="0" style="width:18px;height:18px;"> 추가 안 함</label>'
                    +   '<label style="display:flex;align-items:center;gap:8px;margin:6px 0;font-size:.92rem;font-weight:700;color:#374151;cursor:pointer;"><input type="radio" name="swal-ri-extra" value="1" style="width:18px;height:18px;"> 모집중 1자리 추가</label>'
                    +   '<label style="display:flex;align-items:center;gap:8px;margin:6px 0;font-size:.92rem;font-weight:700;color:#374151;cursor:pointer;"><input type="radio" name="swal-ri-extra" value="2" checked style="width:18px;height:18px;"> 모집중 2자리 추가</label>'
                    + '</div>',
                didOpen: function(){
                    // 대상(전체/체크인한 사람만)·2열 선택에 따라 모집중 선택 가능 여부와 안내 문구를 바꾼다.
                    //  - 남/여 중 많은 쪽이 10명 미만: 10줄까지 자동으로 채우므로 선택 불가(안내만)
                    //  - 10명 이상: 추가 안 함 / 1자리 / 2자리 선택
                    var MIN_ROWS = 10;
                    function refresh(){
                        var onlyIn = document.getElementById('swal-ri-scope').value === 'in';
                        var list = rosters.filter(function(r){ return !onlyIn || r.checked_in; });
                        var m = list.filter(function(r){ return r.gender !== 'F'; }).length;
                        var f = list.filter(function(r){ return r.gender === 'F'; }).length;
                        var hasEvent2 = document.getElementById('swal-ri-event2').value !== '';
                        var enough = Math.max(m, f) >= MIN_ROWS;
                        var enable = enough || hasEvent2;   // 2열이면 다른 행사 인원을 알 수 없어 선택은 열어 둔다.
                        var msg = '남 ' + m + '명 · 여 ' + f + '명 — ' + (enough
                            ? '10명 이상이라 모집중 자리를 추가할지 고를 수 있어요.'
                            : '10명 미만이라 <b>10줄까지 모집중으로 자동으로 채워져요.</b>');
                        if (hasEvent2) { msg += '<br>함께 넣는 행사도 각각 10명 미만이면 10줄까지 자동으로 채워져요.'; }
                        document.getElementById('swal-ri-recruit-msg').innerHTML = msg;
                        document.querySelectorAll('input[name="swal-ri-extra"]').forEach(function(el){ el.disabled = !enable; });
                        document.getElementById('swal-ri-recruit-box').style.opacity = enable ? '1' : '.45';
                    }
                    document.getElementById('swal-ri-scope').addEventListener('change', refresh);
                    document.getElementById('swal-ri-event2').addEventListener('change', refresh);
                    refresh();
                },
                showCancelButton: true,
                reverseButtons: true,
                confirmButtonText: '이미지 다운로드',
                cancelButtonText: '취소',
                preConfirm: function(){
                    return {
                        scope: document.getElementById('swal-ri-scope').value,
                        event2: document.getElementById('swal-ri-event2').value,
                        ageType: document.getElementById('swal-ri-age').value,
                        recruitExtra: (document.querySelector('input[name="swal-ri-extra"]:checked') || { value: '2' }).value
                    };
                }
            });
            if(!pick.isConfirmed){ return; }

            var qs = '?type=' + ROSTER_IMG_TYPE
                + '&rosterEvent={{ $event->id }}'
                + '&scope=' + encodeURIComponent(pick.value.scope)
                + '&ageType=' + encodeURIComponent(pick.value.ageType)
                + '&recruitExtra=' + encodeURIComponent(pick.value.recruitExtra)
                + (pick.value.event2 ? '&rosterEvent2=' + encodeURIComponent(pick.value.event2) : '');

            // 화면 이동 없이 처리: 상세페이지 제작 화면을 "숨김 iframe"으로 불러 명단 반영·이미지 생성·다운로드를 맡기고,
            // 끝나면 iframe 이 postMessage 로 알려준다. (같은 도메인이라 다운로드가 그대로 동작)
            var $btn = $('#rosterImageBtn');
            var original = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>명단 이미지 만드는 중…');

            // 진행 상태 오버레이 — 단계 문구는 숨김 iframe 이 알려주는 대로 갱신한다.
            var $ov = $('#rosterImageOverlay');
            $('#rosterImageOverlayIcon').html('<div class="spinner-border text-pink" style="width:2.5rem;height:2.5rem;" role="status" aria-hidden="true"></div>');
            $('#rosterImageGauge').hide();
            $('#rosterImageGaugeBar').css('width', '0%');
            $('#rosterImageOverlayText').text('참가자 명단 불러오는 중…');
            $('#rosterImageOverlaySub').text('잠시만 기다려 주세요 (고화질 처리 중, 몇 초 걸려요)');
            $ov.css('display', 'flex');

            var frame = document.createElement('iframe');
            frame.style.cssText = 'position:fixed; left:-10000px; top:0; width:1280px; height:800px; border:0; opacity:0; pointer-events:none;';
            frame.setAttribute('aria-hidden', 'true');
            frame.tabIndex = -1;

            var timer = null;
            var sharedFiles = [];
            var finish = function(ok, msg){
                clearTimeout(timer);
                window.removeEventListener('message', onMessage);
                if (frame.parentNode) { frame.parentNode.removeChild(frame); }
                $btn.prop('disabled', false).html(original);
                if (ok && sharedFiles.length) {
                    $('#rosterImageGauge').hide();
                    // 사진첩 저장 — 사용자 탭에서 공유 시트를 연다.
                    var files = sharedFiles;
                    $('#rosterImageOverlayIcon').html('<div style="font-size:2.5rem;line-height:1;">✅</div>');
                    $('#rosterImageOverlayText').text('이미지 ' + files.length + '장이 준비됐어요');
                    $('#rosterImageOverlaySub').html('아래 버튼을 누른 뒤 “이미지 저장”을 선택하면 사진첩에 저장돼요'
                        + '<div style="margin-top:14px;"><button type="button" id="rosterShareSave" class="btn w-100" style="background:#e83e8c;color:#fff;font-weight:700;">사진첩에 저장</button></div>'
                        + '<div style="margin-top:6px;"><button type="button" id="rosterShareClose" class="btn btn-link text-muted w-100">닫기</button></div>');
                    $('#rosterShareClose').on('click', function(){ $ov.hide(); });
                    $('#rosterShareSave').on('click', async function(){
                        try {
                            await navigator.share({ files: files });
                            $ov.hide();
                        } catch (e) {
                            if (e && e.name === 'AbortError') { return; }
                            files.forEach(function(f){
                                var u = URL.createObjectURL(f), a = document.createElement('a');
                                a.href = u; a.download = f.name; document.body.appendChild(a); a.click(); a.remove();
                                setTimeout(function(){ URL.revokeObjectURL(u); }, 10000);
                            });
                            $ov.hide();
                        }
                    });
                } else if (ok) {
                    $('#rosterImageGauge').hide();
                    // 완료 표시를 잠깐 보여준 뒤 닫는다.
                    $('#rosterImageOverlayIcon').html('<div style="font-size:2.5rem;line-height:1;">✅</div>');
                    $('#rosterImageOverlayText').text('다운로드가 완료됐어요');
                    $('#rosterImageOverlaySub').text('다운로드 폴더에서 이미지를 확인해 주세요');
                    setTimeout(function(){ $ov.hide(); }, 1500);
                } else {
                    $ov.hide();
                    salert({text: msg || '이미지를 만들지 못했습니다.', cancel: false});
                }
            };
            var onMessage = function(ev){
                if (ev.origin !== window.location.origin) { return; }
                var d = ev.data || {};
                if (d.source !== 'rotable-roster-download') { return; }
                if (d.progress) {
                    $('#rosterImageOverlayText').text(d.text || '이미지 생성 중…');
                    if (typeof d.pct === 'number') {
                        var pv = Math.max(0, Math.min(100, Math.round(d.pct)));
                        $('#rosterImageGauge').show();
                        $('#rosterImageGaugeBar').css('width', pv + '%');
                        $('#rosterImageGaugePct').text(pv + '%');
                    }
                    return;
                }
                // iPhone/iPad: iframe 이 만든 파일을 받아 둔다. (사진첩 저장은 이 창에서 버튼을 눌러야 한다)
                if (d.files) { sharedFiles = d.files; return; }
                // 파일 저장이 시작될 시간을 잠깐 준 뒤 정리한다.
                if (d.ok) { $('#rosterImageOverlayText').text('파일 저장 중…'); }
                setTimeout(function(){ finish(!!d.ok, d.msg); }, (d.ok && !sharedFiles.length) ? 1500 : 0);
            };
            window.addEventListener('message', onMessage);
            timer = setTimeout(function(){ finish(false, '시간이 오래 걸리고 있어요. 잠시 후 다시 시도해 주세요.'); }, 120000);

            frame.src = ROSTER_IMG_URL + qs;
            document.body.appendChild(frame);
        });

        load();
    });
</script>

{{-- 회원 상세정보 모달 (입장등록 완료자의 "회원 상세보기") --}}
@include('admin.rotation._memberDetailModal', ['event' => $event, 'isSuperAdmin' => $devMode ?? false])

{{-- 참가자 명단 이미지 생성 중 로딩 화면 (숨김 iframe 이 진행 문구를 알려준다) --}}
<div id="rosterImageOverlay"
     style="display:none; position:fixed; inset:0; z-index:2000; background:rgba(17,24,39,0.55); align-items:center; justify-content:center; padding:16px;">
    <div style="background:#ffffff; border-radius:14px; padding:26px 34px; text-align:center; box-shadow:0 10px 30px rgba(0,0,0,0.25); max-width:100%;">
        <div id="rosterImageOverlayIcon"></div>
        <div id="rosterImageOverlayText" style="margin-top:14px; font-size:16px; font-weight:700; color:#374151;"></div>
        <div id="rosterImageOverlaySub" style="margin-top:4px; font-size:13px; color:#9ca3af;"></div>
        <div id="rosterImageGauge" style="display:none; margin-top:16px; width:260px; max-width:100%; margin-left:auto; margin-right:auto;">
            <div style="height:10px; border-radius:999px; background:#f3f4f6; overflow:hidden;">
                <div id="rosterImageGaugeBar" style="height:100%; width:0%; border-radius:999px; background:#e83e8c; transition:width .25s ease;"></div>
            </div>
            <div id="rosterImageGaugePct" style="margin-top:6px; font-size:14px; font-weight:700; color:#e83e8c;">0%</div>
        </div>
    </div>
</div>

@endsection
