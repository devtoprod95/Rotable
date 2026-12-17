{{--
    코드 예시 블록. 슬롯 안의 내용을 이스케이프해서 그대로 보여준다.
    사용법: 슬롯 안의 코드를 verbatim 지시어로 감싸 넣는다. (예시는 realtimeGuide.blade.php 참고)
    - 코드 안의 중괄호 두 개({{ }})나 @ 가 Blade 로 해석되지 않으려면 verbatim 으로 감싸야 한다.
    - verbatim 안의 내용은 컴파일된 PHP 파일에 글자 그대로 들어가므로, PHP 여는 태그는 코드에 직접 쓰지 말고
      &lt;?php 로 적는다. (이미 이스케이프된 &lt; 는 다시 변환하지 않는다)
    - 주석 안에 지시어 이름을 @ 와 함께 쓰면 Blade 가 짝을 잘못 찾으니 쓰지 않는다.
--}}
@props(['title' => null])

<div class="code-block">
    @if ($title)
        <div class="code-block__title">{{ $title }}</div>
    @endif
    <pre class="code-block__pre"><code>{!! htmlspecialchars(trim((string) $slot), ENT_QUOTES, 'UTF-8', false) !!}</code></pre>
</div>
