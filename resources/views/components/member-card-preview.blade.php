{{-- 사용법 · 오프라인 소개 · 상세페이지 샘플의 상대 카드 예시. 에디터와 이미지 저장을 위해 인라인 스타일을 쓴다. --}}
@props([
    'person'    => 'F7',
    'mode'      => 'solo',
    'selected'  => false,
    'highlight' => null,
    'size'      => 'guide',
])

@php
    [$job, $birth, $height, $mbti] = [
        'F1'  => ['미용사', 91, 173, 'ISFP'],
        'F2'  => ['사진작가', 93, 156, 'INFP'],
        'F4'  => ['디자이너', 95, 165, 'ENFP'],
        'F5'  => ['승무원', 94, 168, 'ESFP'],
        'F7'  => ['회사원', 96, 163, 'INFJ'],
        'F10' => ['유치원교사', 92, 160, 'ISFJ'],
        'M3'  => ['회사원', 93, 178, 'ENFP'],
        'M5'  => ['디자이너', 95, 175, 'INFJ'],
        'M8'  => ['개발자', 94, 180, 'ISTP'],
    ][$person];

    $female     = str_starts_with($person, 'F');
    $selectable = in_array($mode, ['solo', 'after', 'vote'], true);
    $showMbti   = in_array($mode, ['solo', 'after', 'wine'], true);
    $fontSize   = match ($size) {
        'editor' => 17,
        'small'  => 8.5,
        default  => 11,
    };

    $spacing = match ($size) {
        'editor' => '0 0 .75em',
        'small'  => '0',
        default  => '1em 0 0',
    };

    $action = 'flex:1 1 8.5em; min-width:0; padding:.7em .15em; border-radius:.8em; font-weight:800; text-align:center; line-height:1.3; white-space:nowrap; box-shadow:0 .15em .3em #0f172a25;';
@endphp
<div style="margin:{{ $spacing }}; padding:.8em; border-radius:1em; font-size:{{ $fontSize }}px; line-height:1.35; text-align:left; color:#1e293b; background:{{ $female ? '#fff1f2' : '#f0f9ff' }}; border:1px solid {{ $female ? '#fecdd3' : '#bae6fd' }};{{ $selected ? ' box-shadow:0 0 0 .2em #b2203c;' : '' }}">
    <div style="display:flex; align-items:flex-start; gap:.5em;">
        <div style="display:flex; flex:1; min-width:0; flex-wrap:wrap; align-items:center; gap:.4em; font-weight:700; white-space:nowrap;">
            <span style="font-size:1.3em; font-weight:900;">{{ $female ? '👩' : '👨' }} {{ substr($person, 1) }}호</span>
            <span style="border-radius:99em; padding:.15em .45em; background:{{ $female ? '#ffe4e6' : '#e0f2fe' }}; color:{{ $female ? '#9f1239' : '#075985' }};">💼 {{ $job }}</span>
            @foreach (["🎂 {$birth}년생", "📏 {$height}cm", "🧠 {$mbti}"] as $spec)
                <span style="border-radius:99em; padding:.1em .4em; border:1px solid #d4d4d8; background:#fff;">{{ $spec }}</span>
            @endforeach
            @if (in_array($mode, ['wine', 'appeal'], true))
                <span style="border-radius:99em; padding:.2em .7em; background:#b2203c; color:#fff;">💌 전달</span>
            @elseif ($mode === 'result')
                <span style="border-radius:99em; padding:.2em .7em; background:#e11d48; color:#fff;">💘 매칭 성공</span>
            @endif
        </div>
        @if ($selectable)
            <span @class(['hl' => $highlight === 'check']) style="flex:none; width:1.9em; height:1.9em; border-radius:50%; text-align:center; line-height:1.9; font-weight:900; border:1px solid {{ $selected ? '#b2203c' : '#cbd5e1' }}; background:{{ $selected ? '#b2203c' : '#fff' }}; color:#fff;">✓</span>
        @endif
    </div>
    @if ($mode === 'result')
        <div style="margin-top:.75em; border-radius:.75em; background:#fff; padding:.55em; color:#be123c; font-size:1.15em; font-weight:900;">📞 010-0000-0000</div>
    @endif
    <div style="display:flex; flex-wrap:wrap; gap:.55em; margin-top:.75em;">
        <span style="{{ $action }} background:linear-gradient(#475569,#334155); color:#fff;">ℹ️ 상세 보기 ›</span>
        @if ($showMbti)
            <span style="{{ $action }} background:linear-gradient(#7c3aed,#6d28d9); color:#fff;">🔮 MBTI 케미 보기 ›</span>
        @endif
    </div>
    @if ($mode === 'after')
        <div @class(['hl' => $highlight === 'after']) style="{{ $action }} margin-top:.65em; background:linear-gradient(#fcd34d,#fbbf24); color:#451a03;">☕ 애프터 선택하기 ›</div>
    @endif
</div>
