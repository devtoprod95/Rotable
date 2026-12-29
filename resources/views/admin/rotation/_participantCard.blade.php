@php
    $platformBadgeCls = [\App\Models\Member::PLATFORM_MUNTO => 'bg-orange-lt', \App\Models\Member::PLATFORM_FRIP => 'bg-cyan-lt'];
    $typeLabels       = \App\Models\EventRound::typeOptions();
    $typeBadgeCls     = [\App\Models\EventRound::TYPE_WINE => 'bg-red-lt', \App\Models\EventRound::TYPE_ONE => 'bg-purple-lt'];

    $memberData = $member->toArray();
    if ($showPassword ?? false) {
        $memberData['password'] = $member->password;
    }
    $memberData['age']                = $member->birth_year ? (now()->year - $member->birth_year + 1) : null;
    $memberData['last_login_at']      = $member->last_login_at?->format('Y-m-d H:i');
    $memberData['last_active_at']     = $member->last_active_at?->format('Y-m-d H:i');
    $memberData['result_reviewed_at'] = $member->result_reviewed_at?->format('Y-m-d H:i');
    // 관리자 표기 라벨(`닉네임(플랫폼)_N호`) — 모달 제목/상세에서 그대로 쓴다.
    $memberLabel         = $memberLabels[$member->id] ?? ($member->name . '호');
    $memberData['label'] = $memberLabel;

    $isFemale   = $member->gender === 'F';
    $phoneRaw   = preg_replace('/\D+/', '', (string) $member->phone);
    $phoneShown = strlen($phoneRaw) === 11 ? preg_replace('/(\d{3})(\d{4})(\d{4})/', '$1-$2-$3', $phoneRaw) : $member->phone;
    // 핵심 프로필(년생·나이 / 직업 / 키 / MBTI)은 한 줄 나열 대신 칸으로 나눠 보여준다.
    $birthLabel = $member->birth_year ? sprintf('%02d년생', $member->birth_year % 100) : null;
    $ageLabel   = $member->birth_year ? (now()->year - $member->birth_year + 1) . '세' : null;
    $lifestyle  = array_filter([
        $member->drink_capacity ? '🍶 ' . $member->drink_capacity : null,
        $member->drink_frequency ? '🍻 ' . $member->drink_frequency : null,
        is_null($member->has_pet) ? null : ('🐾 ' . ($member->has_pet ? '애완동물 있음' : '애완동물 없음')),
        $member->friend_meet_frequency ? '👫 ' . $member->friend_meet_frequency : null,
        $member->religion ? '🙏 ' . $member->religion : null,
    ]);
    $visitCounts = $member->visit_counts ?? [];
@endphp
<div class="pm-card {{ $isFemale ? 'is-f' : 'is-m' }}" data-member-row data-event-id="{{ $member->event_id }}" data-gender="{{ $member->gender }}"
     data-order="{{ $loop->index ?? 0 }}" data-received="{{ (int) $member->received_votes_count }}" data-cast="{{ (int) $member->cast_votes_count }}" data-login="{{ $member->last_login_at?->timestamp ?? 0 }}" data-active="{{ $member->last_active_at?->timestamp ?? 0 }}">
    {{-- ① 번호표 · 라벨 · 플랫폼 · 결제 · 방문 횟수 --}}
    <div class="pm-head">
        @php $isLeftMember = $member->isLeft(); @endphp
        <div class="pm-ticket{{ $isLeftMember ? ' is-left' : '' }}"><small>{{ $isFemale ? '여' : '남' }}</small><b>{{ $isLeftMember ? '이탈자' : $member->name }}</b></div>
        <div class="pm-who">
            <div class="pm-name">{{ $memberLabel }}</div>
            <div class="d-flex flex-wrap gap-1 mt-1">
                <span class="badge {{ $platformBadgeCls[$member->platform] ?? 'bg-secondary-lt' }}">{{ \App\Models\Member::platformLabel($member->platform) ?? ($member->platform ?: '-') }}</span>
                @isset($paymentRoster)
                    @php
                        $payType = $paymentRoster->pay_type ?: \App\Models\EventRoster::PAY_NORMAL;
                        $payText = \App\Models\EventRoster::payTypeOptions()[$payType] ?? $payType;
                        $payback = $paymentRoster->payback;
                        if ($paymentRoster->isTransfer()) {
                            $payText .= ' · ' . ($paymentRoster->paid_amount !== null ? number_format($paymentRoster->paid_amount) . '원' : '금액 미입력');
                        }
                    @endphp
                    <span class="badge text-wrap {{ \App\Models\EventRoster::payTypeBadgeClasses()[$payType] ?? 'bg-secondary-lt' }}">{{ $payText }}</span>
                    @if ($payback)
                        @php $done = $payback->isTransferred(); @endphp
                        <span class="badge text-wrap {{ $done ? 'bg-green-lt' : 'bg-orange-lt' }}">
                            <i class="ti ti-cash me-1"></i>페이백 {{ $payback->payback_rate }}% · {{ number_format($payback->payback_amount) }}원 · {{ $done ? '입금 완료' : '입금 대기' }}
                        </span>
                    @else
                        <span class="badge bg-secondary-lt">페이백 없음</span>
                    @endif
                @endisset
                @foreach ($typeLabels as $typeKey => $typeLabel)
                    @if (! empty($visitCounts[$typeKey]))
                        <span class="badge {{ $typeBadgeCls[$typeKey] ?? 'bg-azure-lt' }}">{{ $typeLabel }} {{ $visitCounts[$typeKey] }}회</span>
                    @endif
                @endforeach
            </div>
        </div>
    </div>

    {{-- ② 핵심 프로필: 직업(한 줄 전체) + 나이 · 키 · MBTI 칸 --}}
    <div class="pm-spec">
        <div class="pm-spec-item is-job">
            <span class="pm-spec-label">직업</span>
            <span class="pm-spec-val">{{ $member->job ?: '-' }}</span>
        </div>
        <div class="pm-spec-item">
            <span class="pm-spec-label">나이</span>
            <span class="pm-spec-val">{{ $birthLabel ?? '-' }}</span>
            @if ($ageLabel)<span class="pm-spec-sub">{{ $ageLabel }}</span>@endif
        </div>
        <div class="pm-spec-item">
            <span class="pm-spec-label">키</span>
            <span class="pm-spec-val">{{ $member->height ? $member->height . 'cm' : '-' }}</span>
        </div>
        <div class="pm-spec-item">
            <span class="pm-spec-label">MBTI</span>
            <span class="pm-spec-val">{{ $member->mbti ? strtoupper($member->mbti) : '-' }}</span>
        </div>
    </div>

    {{-- ③ 정보: 항목명 : 값 --}}
    <dl class="pm-info">
        <div><dt>지역</dt><dd>{{ $member->region ?: '-' }}
            @if (! is_null($member->is_smoker))
                <span class="badge {{ $member->is_smoker ? 'bg-red-lt' : 'bg-green-lt' }} ms-1">{{ $member->is_smoker ? '흡연' : '비흡연' }}</span>
            @endif
        </dd></div>
        @if ($lifestyle)
            <div><dt>생활</dt><dd>{{ implode(' · ', $lifestyle) }}</dd></div>
        @endif
        <div><dt>핸드폰</dt><dd>
            @if ($phoneRaw)
                <a href="tel:{{ $phoneRaw }}" class="text-reset fw-semibold">{{ $phoneShown }}</a>
            @else
                -
            @endif
        </dd></div>
        <div><dt>접속</dt><dd>마지막 로그인 {{ $member->last_login_at?->format('m/d H:i') ?? '기록 없음' }} · 마지막 활동 {{ $member->last_active_at?->format('m/d H:i') ?? '기록 없음' }}</dd></div>
        <div><dt>리뷰</dt><dd>
            @if ($member->result_reviewed_at)
                <span class="badge bg-green-lt"><i class="ti ti-photo-check me-1"></i>첨부 완료</span>
                <span class="text-secondary small ms-1">{{ $member->result_reviewed_at->format('m/d H:i') }}</span>
            @else
                <span class="badge bg-secondary-lt">미첨부</span>
            @endif
        </dd></div>
        @if ($showPassword ?? false)
            <div><dt>비밀번호</dt><dd><span class="text-red fw-bold font-monospace" style="user-select:all; cursor:text;">{{ $member->password ?? '-' }}</span></dd></div>
        @endif
    </dl>

    {{-- ③ 활동: 누르면 해당 목록 모달 (0건은 비활성) --}}
    <div class="pm-stats">
        <button type="button" class="pm-stat btn-voted" data-member-id="{{ $member->id }}" data-member-label="{{ $memberLabel }}" @disabled($member->cast_votes_count < 1)>
            <span class="pm-stat-label">보낸 투표</span><span class="pm-stat-val">{{ $member->cast_votes_count }}</span>
        </button>
        <button type="button" class="pm-stat is-pink btn-voters" data-member-id="{{ $member->id }}" data-member-label="{{ $memberLabel }}" @disabled($member->received_votes_count < 1)>
            <span class="pm-stat-label">받은 투표</span><span class="pm-stat-val">{{ $member->received_votes_count }}</span>
        </button>
        <button type="button" class="pm-stat btn-sent-messages" data-member-id="{{ $member->id }}" data-member-label="{{ $memberLabel }}" @disabled($member->sent_messages_count < 1)>
            <span class="pm-stat-label">메시지</span><span class="pm-stat-val">{{ $member->sent_messages_count }}</span>
        </button>
        <button type="button" class="pm-stat is-yellow btn-sent-requests" data-member-id="{{ $member->id }}" data-member-label="{{ $memberLabel }}" @disabled($member->admin_requests_count < 1)>
            <span class="pm-stat-label">요청</span><span class="pm-stat-val">{{ $member->admin_requests_count }}</span>
        </button>
    </div>

    {{-- ④ 버튼 --}}
    <div class="pm-actions">
        <button type="button" class="btn btn-outline-azure btn-member-detail" data-member='@json($memberData)'>
            <i class="ti ti-id me-1"></i>상세보기 · 수정
        </button>
        @unless ($isLeftMember)
            <button type="button" class="btn btn-outline-orange btn-member-login" data-member-id="{{ $member->id }}">
                <i class="ti ti-login-2 me-1"></i>회원으로 로그인
            </button>
        @endunless
        @if ($isSuperAdmin && $member->phone)
            <a href="{{ route('admin.rotation.history.index', ['phone' => $member->phone]) }}" target="_blank" rel="noopener" class="btn btn-outline-teal">
                <i class="ti ti-history me-1"></i>만남 이력
            </a>
        @endif
    </div>
</div>
