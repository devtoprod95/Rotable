@extends('layouts.app')

@section('title', '행사별 만남 이력')

@section('content')
<style>
    @include('admin.rotation._participantStyles')
    .eh-form > div { min-width:0; }
    .eh-form .choices { margin-bottom:0; }
    .eh-form .choices__inner { min-height:44px; border-radius:var(--tblr-border-radius); background:#fff; }
    .eh-form .choices__heading { background:#f1f4f8; color:#44546a; font-size:.85rem; font-weight:700; }
    .eh-form .choices__list--single { padding-right:1.25rem; overflow-wrap:anywhere; }
    .eh-form .choices.is-open, .card:has(.eh-form .choices.is-open) { position:relative; z-index:10; }
    .eh-grid { align-items:start; }
    .eh-self { width:100%; }
    .eh-self .pm-card { min-width:0; }
    .eh-grid .is-unknown { border-top-color:#667382; }
    .eh-grid .is-unknown .pm-ticket { background:#667382; }
    .eh-grid .pm-head { align-items:center; }
    .eh-form .form-control, .eh-form .form-select, .eh-form .btn { min-height:44px; }
    @media (min-width:1200px) {
        .eh-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width:767px) {
        .eh-form .form-control, .eh-form .form-select { font-size:16px; }
    }
</style>

<div class="card mt-2 mb-3">
    <div class="card-body">
        <form method="get" action="{{ route('admin.rotation.history.event') }}" class="row g-3 align-items-end eh-form">
            <div class="col-12 col-lg">
                <label for="eh-base-event" class="form-label">기준 회차</label>
                <select id="eh-base-event" name="base_event_id" class="form-select" required>
                    <option value="" disabled @selected(!$baseEvent)>{{ $events->isEmpty() ? '등록된 행사가 없습니다' : '기준 회차 선택' }}</option>
                    @foreach ($events as $option)
                        <option value="{{ $option->id }}" @selected($baseEvent?->id === $option->id)>
                            {{ $option->event_time->format('Y.m.d H:i') }} · {{ $option->title }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg-3">
                <label for="eh-member" class="form-label">기준 회원</label>
                <select id="eh-member" name="member_id" class="form-select" @disabled(!$options)>
                    <option value="">{{ !$baseEvent ? '기준 회차를 먼저 선택하세요' : ($options ? '명단에서 회원 선택' : '입장 등록한 회원 없음') }}</option>
                    @php $groups = collect($options)->groupBy('gender', preserveKeys: true); @endphp
                    @foreach (['M' => '남', 'F' => '여'] as $code => $gender)
                        @if ($groups->has($code))
                            <optgroup label="{{ $gender }} · {{ $groups[$code]->count() }}명">
                                @foreach ($groups[$code] as $id => $option)
                                    <option value="{{ $id }}" @selected($selectedId === $id)>{{ $gender }} · {{ $option['label'] }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg">
                <label for="eh-event" class="form-label">조회 회차</label>
                <select id="eh-event" name="event_id" class="form-select" required @disabled(!$selectedId)>
                    <option value="" disabled @selected(!$event)>조회 회차 선택</option>
                    @foreach ($events as $option)
                        <option value="{{ $option->id }}" @selected($event?->id === $option->id)>
                            {{ $option->event_time->format('Y.m.d H:i') }} · {{ $option->title }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg-auto">
                <button class="btn btn-primary w-100 px-4" @disabled($events->isEmpty())><i class="ti ti-search me-1"></i> 조회</button>
            </div>
        </form>
        @if ($errors->any())
            <div class="text-danger mt-2" role="alert">{{ $errors->first() }}</div>
        @endif
    </div>
</div>

<div id="eh-results">
@php $attended = $event && $profileEvent?->id === $event->id; @endphp
@if ($event && $partners !== null)
    <section class="card mb-3">
        <div class="card-body">
            <h3 class="card-title mb-1"><i class="ti ti-user-circle me-1"></i> 기준 회원</h3>
            @if ($me)
                <div class="text-muted text-break mb-2">
                    @unless ($attended)
                        <span class="badge bg-azure-lt me-1">최근 참여 회차</span>
                    @endunless
                    {{ $profileEvent->label }}
                </div>
                <div class="eh-self">
                    @include('admin.rotation._participantCard', ['member' => $me])
                </div>
            @else
                <div>선택 회차와 그 이전에 등록한 정보가 없습니다.</div>
            @endif
        </div>
    </section>
@endif
@if ($baseEvent && !$options)
    <div class="alert alert-info" role="status">기준 회차에 입장 등록한 회원이 없습니다. 다른 기준 회차를 선택해 주세요.</div>
@elseif ($partners !== null && $partners->isEmpty())
    <div class="alert alert-info" role="status">{{ $attended ? '본인 외에 입장 등록한 회원이 없습니다.' : '이전 참석자와 프로필명이 같은 신청자가 없습니다.' }}</div>
@elseif ($partners !== null)
    @php
        $defaultGender = $me?->gender === 'M' ? 'F' : 'M';
        $tabs          = [
            ['value' => 'M', 'label' => '남', 'color' => 'blue', 'count' => $partners->where('gender', 'M')->count()],
            ['value' => 'F', 'label' => '여', 'color' => 'pink', 'count' => $partners->where('gender', 'F')->count()],
        ];
    @endphp
    <section class="card">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h3 class="card-title mb-0"><i class="ti ti-users me-1"></i> 참여자 명단</h3>
                <span class="badge bg-teal-lt p-2">{{ $attended ? '함께 참여' : '프로필명 일치' }} <span id="eh-count" aria-live="polite"></span></span>
            </div>
            <div class="text-muted small mt-1">
                {{ $attended ? '기준 회원을 제외하고 이 회차에 함께 입장한 회원입니다.' : '이전 행사에 함께 참석한 사람과 이름이 같은 신청자입니다. 동명이인일 수 있습니다.' }}
            </div>
            <div class="member-view-bar mt-3 mb-3">
                <div class="btn-group member-gender-tabs" role="group" aria-label="성별 보기">
                    @foreach ($tabs as $tab)
                        <input type="radio" class="btn-check" name="eh-gender" id="eh-tab-{{ $loop->index }}"
                               value="{{ $tab['value'] }}" autocomplete="off" @checked($tab['value'] === $defaultGender)>
                        <label for="eh-tab-{{ $loop->index }}" class="btn btn-outline-{{ $tab['color'] }}">
                            {{ $tab['label'] }} {{ $tab['count'] }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="pm-grid eh-grid">
                @foreach ($partners as $partner)
                    @if ($partner instanceof \App\Models\Member)
                        @include('admin.rotation._participantCard', ['member' => $partner])
                        @continue
                    @endif
                    @php
                        $roster   = $partner;
                        $gender   = match ($roster->gender) { 'M' => '남', 'F' => '여', default => '미상' };
                        $color    = match ($roster->gender) { 'M' => 'is-m', 'F' => 'is-f', default => 'is-unknown' };
                        $platform = match ($roster->platform) {
                            \App\Models\Member::PLATFORM_MUNTO => 'bg-orange-lt',
                            \App\Models\Member::PLATFORM_FRIP  => 'bg-cyan-lt',
                            default                            => 'bg-secondary-lt',
                        };
                    @endphp
                    <article class="pm-card {{ $color }}" data-gender="{{ $roster->gender }}">
                        <div class="pm-head">
                            <div class="pm-ticket {{ $roster->isLeft() ? 'is-left' : '' }}">
                                @if ($roster->isLeft() || $roster->ticket_no)
                                    <small>{{ $gender }}</small>
                                    <b>{{ $roster->isLeft() ? '이탈' : $roster->ticket_no }}</b>
                                @else
                                    <b>{{ $gender }}</b>
                                @endif
                            </div>
                            <div class="pm-who">
                                <div class="pm-name">{{ $roster->name }}</div>
                                <span class="badge mt-1 {{ $platform }}">{{ \App\Models\Member::platformLabel($roster->platform) ?? '플랫폼 미상' }}</span>
                            </div>
                        </div>
                        <dl class="pm-info">
                            <div><dt>출생연도</dt><dd>{{ $roster->birth_year ?: '-' }}</dd></div>
                            <div><dt>직업</dt><dd>{{ $roster->job ?: '-' }}</dd></div>
                            <div><dt>키</dt><dd>{{ $roster->height ? $roster->height.'cm' : '-' }}</dd></div>
                            <div><dt>장점</dt><dd>{{ $roster->merit ?: '-' }}</dd></div>
                        </dl>
                        <div class="text-muted small mt-2">입장 등록 정보가 없어 신청 명단만 표시합니다.</div>
                    </article>
                @endforeach
            </div>
            <p id="eh-empty" class="text-center text-muted py-4 mb-0 d-none" role="status">해당 성별의 회원이 없습니다.</p>
        </div>
    </section>
@endif

</div>

@if ($memberLabels)
    @include('admin.rotation._messagesModal')
    @include('admin.rotation._requestsModal')
    @include('admin.rotation._participantModals')
@endif
<script>
    (() => {
        const baseSelect   = document.getElementById('eh-base-event');
        const memberSelect = document.getElementById('eh-member');
        const eventSelect  = document.getElementById('eh-event');
        const form         = baseSelect.form;

        if (!memberSelect.disabled && typeof Choices !== 'undefined') {
            new Choices(memberSelect, {
                allowHTML:              false,
                shouldSort:             false,
                searchEnabled:          true,
                searchFields:           ['label'],
                searchResultLimit:      -1,
                searchPlaceholderValue: '프로필명 또는 번호표 검색',
                itemSelectText:         '',
                noResultsText:          '일치하는 회원이 없습니다.',
                noChoicesText:          '선택할 회원이 없습니다.',
                fuseOptions:            { threshold: 0.3, ignoreLocation: true },
            });
        }

        baseSelect.addEventListener('change', () => {
            const url = new URL(form.action);
            url.searchParams.set(baseSelect.name, baseSelect.value);
            window.location.assign(url);
        });

        memberSelect.addEventListener('change', () => {
            eventSelect.disabled = !memberSelect.value;
            if (eventSelect.value) {
                form.requestSubmit();
            }
        });

        eventSelect.addEventListener('change', () => form.requestSubmit());

        const tabs  = document.querySelectorAll('input[name="eh-gender"]');
        const cards = document.querySelectorAll('.eh-grid .pm-card');
        if (!tabs.length) return;

        function filterPartners() {
            const gender = document.querySelector('input[name="eh-gender"]:checked').value;
            let visible  = 0;
            cards.forEach(card => {
                const show = card.dataset.gender === gender;
                card.classList.toggle('d-none', !show);
                if (show) visible++;
            });
            document.getElementById('eh-count').textContent = visible + '명';
            document.getElementById('eh-empty').classList.toggle('d-none', visible > 0);
        }
        tabs.forEach(tab => tab.addEventListener('change', filterPartners));
        filterPartners();
    })();
</script>
@endsection
