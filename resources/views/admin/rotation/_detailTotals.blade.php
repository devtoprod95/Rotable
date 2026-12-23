{{-- 종료된 행사가 없을 때도 나중에 저장본을 열면 이 위치에 누적 수치를 표시한다. --}}
@if ($totals['events'] === 0)
    <div data-setting-block="totals" style="display:none;">&#8203;</div>
@else
    <div data-setting-block="totals" style="margin-bottom:32px; border:1px solid #e5e7eb; border-radius:12px; overflow:hidden; text-align:center;">
        <div style="background:#0ea5e9; padding:16px 12px; font-size:39px; font-family:'Jua',sans-serif; font-weight:400; letter-spacing:0.5px; color:#ffffff;">
            숫자로 보는 로테이블
        </div>
        <div style="background:#f0f9ff; padding:24px 14px 18px;">
            <div style="display:flex; align-items:center; padding:12px 0;">
                @foreach ([
                    'people'     => ['누적 참여 인원', '명'],
                    'pairs'      => ['누적 매칭', '쌍'],
                    'match_rate' => ['매칭 성공률', '%'],
                    'events'     => ['진행 횟수', '회'],
                ] as $key => [$label, $unit])
                    <div style="flex:1; box-sizing:border-box;{{ $loop->first ? '' : ' border-left:2px solid #bae6fd;' }}">
                        <div style="font-size:30px; font-weight:800; color:#374151;">{{ $label }}</div>
                        <div style="font-size:50px; font-weight:900; color:{{ in_array($key, ['pairs', 'match_rate'], true) ? '#be185d' : '#0369a1' }}; margin-top:10px; line-height:1.25; white-space:nowrap;">
                            {{ number_format($totals[$key]) }}<span style="font-size:32px; margin-left:4px;">{{ $unit }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
            <div style="font-size:25px; color:#475569; margin-top:14px;">로테이블 종료 회차 기준</div>
        </div>
    </div>
@endif
