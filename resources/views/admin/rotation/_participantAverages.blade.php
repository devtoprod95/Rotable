<div class="d-flex w-100 bg-surface rounded-3 py-2 text-nowrap lh-sm" style="--tblr-font-weight-bold: 900;" title="이탈자 제외 · 각 항목에 값이 있는 사람 기준">
    <div class="col d-flex flex-wrap align-items-center justify-content-center gap-2 border-end">
        <span class="fs-4 fw-semibold text-body">평균 나이</span>
        <strong class="fs-2" data-avg-age>{{ isset($average['age']) ? $average['age'] . '세' : '-' }}</strong>
    </div>
    <div class="col d-flex flex-wrap align-items-center justify-content-center gap-2">
        <span class="fs-4 fw-semibold text-body">평균 키</span>
        <strong class="fs-2" data-avg-height>{{ isset($average['height']) ? $average['height'] . 'cm' : '-' }}</strong>
    </div>
</div>
