<?php

/*
|--------------------------------------------------------------------------
| 신청 플랫폼 링크 (유형별)
|--------------------------------------------------------------------------
| 오프라인 소개 페이지(/public/offline) 신청 버튼에 쓴다. 유형(와인파티 / 1:1)마다 플랫폼 상품 주소가 다를 수 있다.
| URL 은 .env 에서 지정하고, 비어 있으면 카드가 '준비중'으로 비활성 표시된다.
*/
return [
    'platforms' => [
        'munto' => [
            'name'  => '문토',
            'color' => '#ff7a1a',
            'urls'  => [
                'wine' => env('PROMO_WINE_MUNTO_URL'),
                'one'  => env('PROMO_ONE_MUNTO_URL'),
            ],
        ],
        'frip'  => [
            'name'  => '프립',
            'color' => '#7b4dff',
            'urls'  => [
                // 기본값: 프립 상품 주소 (.env 에 값이 있으면 그 값을 쓴다)
                'wine' => env('PROMO_WINE_FRIP_URL', 'https://www.frip.co.kr/products/193812'),
                'one'  => env('PROMO_ONE_FRIP_URL', 'https://www.frip.co.kr/products/193812'),
            ],
        ],
    ],
];
