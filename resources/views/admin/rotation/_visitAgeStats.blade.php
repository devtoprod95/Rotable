@php
    $ageTabs = ['all' => '전체'] + $types;
    $known   = collect($visitAges['all']['groups'])->where('known', true);
    $leaders = $known->where('total', $known->max('total'));
@endphp
<style>
    .visit-age { font-variant-numeric:tabular-nums; }
    .visit-age .nav-link { padding:.45rem .75rem; font-weight:600; }
    .visit-age__row { display:grid; align-items:center; grid-template-columns:5rem minmax(0,1fr) 10rem 10rem; gap:1rem; padding:.55rem 0; }
    .visit-age__row + .visit-age__row { border-top:1px solid var(--tblr-border-color); }
    .visit-age__row .progress { height:.7rem; border-radius:1rem; }
    .visit-age__counts { display:flex; justify-content:flex-end; gap:.75rem; flex-wrap:wrap; }
    @media (max-width:767.98px) {
        .visit-age__row { grid-template-columns:auto 1fr; gap:.35rem; }
        .visit-age__row .progress { grid-column:1/-1; grid-row:2; }
        .visit-age__counts { grid-column:1/-1; justify-content:flex-start; font-size:.8rem; }
        .visit-age .nav { width:100%; }
        .visit-age .nav-link { flex:1 1 auto; padding:.5rem .25rem; font-size:.8rem; }
    }
</style>
<section class="visit-age mt-3 border rounded-3 p-3" aria-labelledby="visitAgeTitle">
    <div class="d-flex align-items-center flex-wrap gap-2">
        <h4 class="mb-0" id="visitAgeTitle">연령대별 참여</h4>
        @if ($leaders->count() === 1)
            <span class="badge bg-blue-lt text-wrap">전체 최다 {{ $leaders->first()['label'] }} · {{ number_format($leaders->first()['total']) }}명</span>
        @endif
    </div>
    <div class="nav nav-pills mt-3" role="tablist" aria-label="행사 유형별 연령 분포">
        @foreach ($ageTabs as $key => $label)
            <button type="button" class="nav-link {{ $loop->first ? 'active' : '' }}"
                    role="tab" id="ageTab-{{ $key }}" aria-controls="agePanel-{{ $key }}"
                    aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                    data-bs-toggle="pill" data-bs-target="#agePanel-{{ $key }}">{{ $label }}</button>
        @endforeach
    </div>
    <div class="tab-content mt-3">
        @foreach ($ageTabs as $key => $label)
            @php
                $groups = $visitAges[$key]['groups'];
                $total  = $visitAges[$key]['total'];
            @endphp
            <div class="tab-pane {{ $loop->first ? 'active' : '' }}" role="tabpanel"
                 id="agePanel-{{ $key }}" aria-labelledby="ageTab-{{ $key }}" tabindex="0">
                @if ($total)
                    <div class="small text-muted mb-1">{{ $label }} 참여 인원 {{ number_format($total) }}명 중 연령대별 비중</div>
                    @foreach ($groups as $group)
                        @php
                            $share   = $group['total'] / $total * 100;
                            $unknown = $group['total'] - $group['male'] - $group['female'];
                        @endphp
                        <div class="visit-age__row">
                            <strong>{{ $group['label'] }}</strong>
                            <div class="progress" aria-hidden="true">
                                <div class="progress-bar bg-blue" style="width:{{ $group['male'] / $total * 100 }}%"></div>
                                <div class="progress-bar bg-pink" style="width:{{ $group['female'] / $total * 100 }}%"></div>
                                @if ($unknown)
                                    <div class="progress-bar bg-secondary" style="width:{{ $unknown / $total * 100 }}%"></div>
                                @endif
                            </div>
                            <div class="text-end">
                                <strong>{{ number_format($group['total']) }}명</strong>
                                <span class="text-muted ms-1">{{ number_format($share, 1) }}%</span>
                            </div>
                            <div class="visit-age__counts">
                                <span class="text-blue">남 {{ number_format($group['male']) }}명</span>
                                <span class="text-pink">여 {{ number_format($group['female']) }}명</span>
                                @if ($unknown)
                                    <span class="text-secondary">성별 미상 {{ number_format($unknown) }}명</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="text-muted text-center py-2">아직 참여 기록이 없습니다.</div>
                @endif
            </div>
        @endforeach
    </div>
    <div class="small text-muted mt-2">
        행사마다 입장등록한 사람을 1명씩 세며 재방문도 포함해요.
        나이는 행사 연도에서 출생연도를 뺀 값이에요. 행사 일시가 없으면 등록 연도를 사용해요.
    </div>
</section>
