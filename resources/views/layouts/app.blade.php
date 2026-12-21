<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>

    <meta name="description" content="Laravel 13 기반의 관리자 전용 페이지 보일러플레이트 프로젝트입니다. 새 프로젝트를 시작할 때 바로 이어서 작업할 수 있도록 관리자 페이지의 기본 레이아웃(헤더, 사이드 네비게이션, 인증 등)을 미리 구축해 둬 프로젝트의 작업속도를 보장하기 위해 개발되졌습니다.">
    <meta name="keywords" content="대시보드, 웹개발, 어드민">

    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">
    <link rel="apple-touch-icon" sizes="72x72" href="{{ asset('images/logo.png') }}">
    <link rel="apple-touch-icon" sizes="114x114" href="{{ asset('images/logo.png') }}">

    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', 'Dashboard')">
    <meta property="og:description" content="Laravel 13 기반의 관리자 전용 페이지 보일러플레이트 프로젝트입니다. 새 프로젝트를 시작할 때 바로 이어서 작업할 수 있도록 관리자 페이지의 기본 레이아웃(헤더, 사이드 네비게이션, 인증 등)을 미리 구축해 둬 프로젝트의 작업속도를 보장하기 위해 개발되졌습니다.">
    <meta property="og:image" content="{{ asset('images/logo.png') }}">
    <meta property="og:url" content="{{ url()->current() }}">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', 'Dashboard')">
    <meta name="twitter:description" content="Laravel 13 기반의 관리자 전용 페이지 보일러플레이트 프로젝트입니다. 새 프로젝트를 시작할 때 바로 이어서 작업할 수 있도록 관리자 페이지의 기본 레이아웃(헤더, 사이드 네비게이션, 인증 등)을 미리 구축해 둬 프로젝트의 작업속도를 보장하기 위해 개발되졌습니다.">
    <meta name="twitter:image" content="{{ asset('images/logo.png') }}">

    <title>@yield('title', 'Dashboard')</title>
    <link rel="stylesheet" href="{{ asset('css/tabler.min.css') }}">
    {{-- <link rel="stylesheet" href="{{ asset('css/tabler-icons.min.css') }}"> --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/flatpickr.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sweetalert2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/tabulator_bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/choices.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}?v={{ filemtime(public_path('css/custom.css')) }}">

    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body class="antialiased">

    <div class="wrapper">

        <x-header />

        <div class="page-wrapper">
            <div class="page-header d-print-none">
                <div class="container-xl">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                        <h2 class="page-title mb-0 d-flex align-items-center flex-wrap gap-2">
                            <span>@yield('title', 'Dashboard')</span>
                            @yield('pageTitleExtra')
                        </h2>

                        @php
                            $breadcrumbs = \App\Enums\Menu::menuPath();
                        @endphp

                        @if(!empty($breadcrumbs))
                            <ol class="breadcrumb breadcrumb-arrows mb-0 ms-md-auto">
                                @php
                                    // 현재 페이지가 메뉴에 없는 하위 화면(예: 행사 상세)일 때,
                                    // 뷰가 @section('breadcrumbCurrent') 로 실제 화면명을 지정하면 마지막 크럼으로 덧붙인다.
                                    $breadcrumbCurrent = trim($__env->yieldContent('breadcrumbCurrent'));
                                @endphp
                                @foreach($breadcrumbs as $breadcrumb)
                                    @php $isLastCrumb = $loop->last && $breadcrumbCurrent === ''; @endphp
                                    <li class="breadcrumb-item">
                                        @if(!empty($breadcrumb['route']))
                                            <a
                                                href="{{ route($breadcrumb['route']) }}"
                                                class="{{ $isLastCrumb ? 'text-primary fw-semibold' : '' }}"
                                            >
                                                {{ $breadcrumb['name'] }}
                                            </a>
                                        @else
                                            <span>{{ $breadcrumb['name'] }}</span>
                                        @endif
                                    </li>
                                @endforeach
                                @if($breadcrumbCurrent !== '')
                                    <li class="breadcrumb-item active" aria-current="page">
                                        <span class="text-primary fw-semibold">{{ $breadcrumbCurrent }}</span>
                                    </li>
                                @endif
                            </ol>
                        @endif
                    </div>
                </div>
            </div>
            <div class="page-body mt-0">
                <div class="container-xl">
                    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
                    <script src="{{ asset('js/tabler.min.js') }}?v={{ filemtime(public_path('js/tabler.min.js')) }}"></script>
                    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
                    <script src="https://npmcdn.com/flatpickr/dist/l10n/ko.js"></script>
                    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/tabulator/6.3.0/js/tabulator.min.js"></script>
                    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
                    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
                    @auth('admin')
                        @php
                            $adminReverb = [
                                'key' => config('broadcasting.connections.reverb.key'),
                            ] + config('broadcasting.reverb_client', []);
                        @endphp
                        <script>
                            // 요청 위젯과 로테이션 화면은 같은 Reverb 연결을 공유한다.
                            (function(cfg){
                                if(typeof Pusher === 'undefined' || !cfg.key || !cfg.host){ return; }
                                try {
                                    window.adminPusher = new Pusher(cfg.key, {
                                        wsHost:               cfg.host,
                                        wsPort:               cfg.port || 80,
                                        wssPort:              cfg.port || 443,
                                        forceTLS:             cfg.scheme === 'https',
                                        enabledTransports:    ['ws', 'wss'],
                                        disableStats:         true,
                                        cluster:              '',
                                        channelAuthorization: {
                                            endpoint:  @json(url('/broadcasting/auth')),
                                            transport: 'ajax',
                                            headers:   { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                                        },
                                    });
                                } catch(error){
                                    console.error('관리자 Reverb 연결 실패', error);
                                }
                            })(@json($adminReverb));
                        </script>
                    @endauth
                    {{-- QR 이미지 생성 (전역: QRCode) --}}
                    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

                    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
                    <script src="{{ asset('js/common.js') }}?v={{ filemtime(public_path('js/common.js')) }}"></script>

                    <script>
                        // 이중 모달 입력 불가 수정 (전역):
                        //  Bootstrap 모달이 열려 있으면 포커스 트랩이 document 의 focusin 을 감시해, 모달 밖(= 그 위에 뜬
                        //  SweetAlert 의 입력창/select)으로 가는 포커스를 모달 안으로 되돌린다. 그래서 모달 위 팝업에서
                        //  글자를 입력하거나 드롭다운을 고를 수 없었다.
                        //  → SweetAlert 컨테이너 안에서 발생한 focusin 은 capture 단계에서 전파를 끊어 트랩이 못 보게 한다.
                        document.addEventListener('focusin', function (e) {
                            if (e.target && e.target.closest && e.target.closest('.swal2-container')) {
                                e.stopPropagation();
                            }
                        }, true);
                    </script>
                    <script>
                        $(document).ready(function() {
                            // 전역 로딩 모달 — 동시/연쇄 ajax 요청에서도 안전하게 닫히도록 "진행 중 요청 수"로 관리한다.
                            //  문제: 단일 핸들(loadingSwal)로 관리하면, 한 요청의 success 안에서 또 다른 요청을 시작할 때
                            //        beforeSend 가 핸들을 덮어써 먼저 뜬 로딩이 안 닫히고 무한로딩처럼 남는다.
                            //        (특히 모바일에서 네이티브 alert 블로킹 + Swal 애니메이션이 겹치며 close 가 씹힘)
                            //  해결: 진행 중 요청 수(pending)가 0→1 일 때만 열고, 1→0 일 때만 닫는다.
                            var ajaxPending = 0;

                            function showGlobalLoading(){
                                if (ajaxPending === 0) {
                                    Swal.fire({
                                        title: '처리 중...',
                                        allowOutsideClick: false,
                                        allowEscapeKey: false,
                                        showConfirmButton: false,
                                        background: 'transparent',
                                        color: '#ffffff',
                                        didOpen: () => { Swal.showLoading(); },
                                    });
                                }
                                ajaxPending++;
                            }

                            function hideGlobalLoading(){
                                ajaxPending = Math.max(0, ajaxPending - 1);
                                if (ajaxPending === 0) {
                                    // 현재 '로딩' Swal 일 때만 닫는다. (salert 등 다른 Swal 이 열려 있으면 건드리지 않음)
                                    if (Swal.isVisible() && Swal.getTitle() && Swal.getTitle().textContent === '처리 중...') {
                                        Swal.close();
                                    }
                                }
                            }

                            $.ajaxSetup({
                                headers: {
                                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                                },
                                beforeSend: function() {
                                    showGlobalLoading();
                                },
                                complete: function() {
                                    hideGlobalLoading();
                                }
                            });

                            $('.btn-logout').on('click', async function(e){
                                e.preventDefault();

                                if(await salert({text: '정말 로그아웃 하겠습니까?'})){
                                    $.ajax({
                                        url: "{{ route('admin.logout') }}",
                                        type: 'POST',
                                        success: function(res) {
                                            alert(res?.msg);
                                            if( res?.status === 200 ){
                                                location.href = "/admin/dashboard";
                                            }
                                        },
                                        error: function(xhr) {
                                            var res = xhr?.responseJSON;
                                            alert(res?.error?.message ?? '오류가 발생했습니다.');
                                        }
                                    });
                                }

                            });
                        });
                    </script>


                    @if (session('alert'))
                        <script>
                            Swal.fire({
                                icon: 'info',
                                title: '알림',
                                text: "{{ session('alert') }}",
                                confirmButtonText: '확인',
                                timer: 1300, // 후에 자동으로 닫힘
                                timerProgressBar: true // 진행률 바를 보여주어 남은 시간을 시각화
                            });
                        </script>
                    @endif

                    @yield('content')
                </div>
            </div>

            @if (session()->has('impersonator_id'))
                @php
                    $impersonator = \App\Models\Admin::find(session('impersonator_id'));
                @endphp
                <div id="impersonationFloatingContainer" class="position-fixed bottom-0 end-0 m-3 d-flex flex-column align-items-end" style="z-index: 99999;">
                    {{-- 축소/접힌 상태 (미니 원형 플로팅 버튼) --}}
                    <button type="button" id="impersonationMiniBtn" class="btn btn-warning rounded-circle shadow-lg d-none align-items-center justify-content-center border border-2 border-dark" style="width: 48px; height: 48px;" title="로그인 대행 중 (클릭하여 펼치기)">
                        <i class="ti ti-user-check fs-2"></i>
                    </button>

                    {{-- 펼쳐진 상태 바 --}}
                    <div id="impersonationFullBar" class="p-3 bg-dark text-white rounded-3 shadow-lg border border-warning d-flex align-items-center gap-3" style="backdrop-filter: blur(10px); background-color: rgba(30, 41, 59, 0.95) !important;">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-warning text-dark fw-bold px-2 py-1">
                                <i class="ti ti-user-check me-1"></i> 로그인 대행 중
                            </span>
                            <span class="text-white small">
                                현재 <strong>{{ auth('admin')->user()?->name }}</strong> 계정으로 접속 중입니다.
                                @if ($impersonator)
                                    <span class="text-muted">(기존 관리자: {{ $impersonator->name }})</span>
                                @endif
                            </span>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <button type="button" class="btn btn-warning btn-sm fw-bold btn-impersonate-leave">
                                <i class="ti ti-arrow-back-up me-1"></i> 기존 관리자로 복귀
                            </button>
                            <button type="button" id="btnCollapseImpersonation" class="btn btn-outline-secondary btn-sm text-white px-2" title="접기">
                                <i class="ti ti-minus"></i> 접기
                            </button>
                        </div>
                    </div>
                </div>

                <script>
                    $(document).ready(function() {
                        const STORAGE_KEY = 'impersonation_bar_collapsed';
                        const $container = $('#impersonationFloatingContainer');
                        const $miniBtn = $('#impersonationMiniBtn');
                        const $fullBar = $('#impersonationFullBar');

                        // 이전 접기/펼치기 상태 복원
                        if (localStorage.getItem(STORAGE_KEY) === 'true') {
                            $fullBar.addClass('d-none').removeClass('d-flex');
                            $miniBtn.removeClass('d-none').addClass('d-flex');
                        }

                        // 접기 버튼 클릭
                        $('#btnCollapseImpersonation').on('click', function(e) {
                            e.stopPropagation();
                            $fullBar.addClass('d-none').removeClass('d-flex');
                            $miniBtn.removeClass('d-none').addClass('d-flex');
                            localStorage.setItem(STORAGE_KEY, 'true');
                        });

                        // 미니 버튼 클릭 시 펼치기
                        $miniBtn.on('click', function() {
                            $miniBtn.addClass('d-none').removeClass('d-flex');
                            $fullBar.removeClass('d-none').addClass('d-flex');
                            localStorage.setItem(STORAGE_KEY, 'false');
                        });

                        // 원래 관리자로 복귀
                        $('.btn-impersonate-leave').on('click', async function(e) {
                            e.preventDefault();
                            if (await salert({text: '기존 관리자 계정으로 복귀하시겠습니까?'})) {
                                $.ajax({
                                    url: "{{ route('admin.impersonate.leave') }}",
                                    type: 'POST',
                                    success: function(res) {
                                        alert(res?.msg);
                                        if (res?.status === 200) {
                                            localStorage.removeItem(STORAGE_KEY);
                                            location.href = "{{ route('admin.index') }}";
                                        }
                                    },
                                    error: function(xhr) {
                                        var res = xhr?.responseJSON;
                                        alert(res?.error?.message ?? '오류가 발생했습니다.');
                                    }
                                });
                            }
                        });
                    });
                </script>
            @endif

            <x-footer />
        </div>

    </div>

    {{-- 회원 → 관리자 요청하기 플로팅 위젯 (모든 관리자 페이지 공통) --}}
    <x-admin-requests-widget />

</body>
</html>
