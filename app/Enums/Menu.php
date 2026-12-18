<?php

namespace App\Enums;

use Illuminate\Support\Str;

enum Menu: string
{
    case Dashboard = 'dashboard';
    case Rotation  = 'rotation';
    case Finance   = 'finance';
    case Manual    = 'manual';
    case Dev       = 'dev';
    case Admin     = 'admin';
    case Settings  = 'settings';

    private static function menuDefinitions(): array
    {
        return [
            self::Dashboard->value => [
                'name'    => '대시보드',
                'icon'    => 'dashboard',
                'route'   => 'admin.dashboard',
                'pattern' => 'admin.dashboard*',
            ],
            self::Rotation->value => [
                'name'     => '행사',
                'icon'     => 'calendar-event',
                'pattern'  => 'admin.rotation*',
                // 시간 순서: 행사 운영(목록 → 상세 → 체크인 → 로테이션 진행) → 홍보(공개 페이지 포함) → 안내 → 기타(이모지·QR) → 분석·도구
                'children' => [
                    [
                        // 행사 목록 → 행사 상세 → 체크인 → 로테이션 진행 (행사 하나를 만들고 당일 운영하는 흐름)
                        'name'     => '행사 운영',
                        // 행사별 매출은 정산(admin.finance.*) 으로 옮겼다. 운영 화면만 나열한다.
                        'pattern'  => ['admin.rotation.event.index*', 'admin.rotation.event.create*', 'admin.rotation.event.detail*', 'admin.rotation.event.checkin*', 'admin.rotation.event.payback*', 'admin.rotation.checkin*', 'admin.rotation.seating*', 'admin.rotation.payback*'],
                        'children' => [
                            // 목록/생성만. (상세·체크인 등 event.* 하위 화면은 아래 메뉴가 각각 맡는다)
                            ['name' => '행사 목록', 'route' => 'admin.rotation.event.index', 'pattern' => ['admin.rotation.event.index*', 'admin.rotation.event.create*']],
                            // 지금 운영할 행사(진행 중 > 가까운 예정 > 최근)의 상세로 바로 이동한다. (행사는 화면 상단 탭바에서 바꾼다.)
                            ['name' => '행사 상세', 'route' => 'admin.rotation.event.detail.current', 'pattern' => 'admin.rotation.event.detail*'],
                            // 가장 가까운 진행 예정 행사의 체크인으로 바로 이동한다.
                            ['name' => '체크인', 'route' => 'admin.rotation.checkin.current', 'pattern' => ['admin.rotation.event.checkin*', 'admin.rotation.checkin*']],
                            ['name' => '로테이션 진행', 'route' => 'admin.rotation.seating.index', 'pattern' => 'admin.rotation.seating*'],
                            // 행사 후 페이백(100%/80%) 입금 관리
                            ['name' => '페이백 관리', 'route' => 'admin.rotation.payback.current', 'pattern' => ['admin.rotation.event.payback*', 'admin.rotation.payback*']],
                        ],
                    ],
                    [
                        'name'     => '홍보',
                        'pattern'  => ['admin.rotation.detail*', 'admin.rotation.invite*', 'admin.rotation.feed*', 'admin.rotation.public-hub*'],
                        'children' => [
                            ['name' => '상세페이지 제작', 'route' => 'admin.rotation.detail.index', 'pattern' => 'admin.rotation.detail*'],
                            ['name' => '초대 멘트', 'route' => 'admin.rotation.invite', 'pattern' => 'admin.rotation.invite*'],
                            // 행사 종료 후 플랫폼(문토 · 프립)에 올릴 1:1 이미지 · 글
                            ['name' => '후기 피드', 'route' => 'admin.rotation.feed', 'pattern' => 'admin.rotation.feed*'],
                            ['name' => '공개 페이지', 'route' => 'admin.rotation.public-hub', 'pattern' => 'admin.rotation.public-hub*'],
                        ],
                    ],
                    [
                        'name'     => '안내',
                        'pattern'  => ['admin.rotation.guide.index*', 'admin.rotation.guide.notice*', 'admin.rotation.guide.script*'],
                        'children' => [
                            ['name' => '안내 슬라이드', 'route' => 'admin.rotation.guide.index', 'pattern' => 'admin.rotation.guide.index*'],
                            ['name' => '채팅방 공지', 'route' => 'admin.rotation.guide.notice', 'pattern' => 'admin.rotation.guide.notice*'],
                            ['name' => '발표 멘트 편집', 'route' => 'admin.rotation.guide.script', 'pattern' => 'admin.rotation.guide.script*'],
                        ],
                    ],
                    [
                        'name'     => '기타',
                        'pattern'  => ['admin.rotation.guide.emoji*', 'admin.rotation.qr*'],
                        'children' => [
                            ['name' => '이모지 모음', 'route' => 'admin.rotation.guide.emoji', 'pattern' => 'admin.rotation.guide.emoji*'],
                            ['name' => 'QR코드 설정', 'route' => 'admin.rotation.qr.index', 'pattern' => 'admin.rotation.qr*'],
                        ],
                    ],
                    [
                        'name'     => '분석·도구',
                        'pattern'  => ['admin.rotation.history*', 'admin.rotation.bep*', 'admin.rotation.split*'],
                        'children' => [
                            ['name' => '만남 이력 기본 조회', 'route' => 'admin.rotation.history.index', 'pattern' => 'admin.rotation.history.index*'],
                            ['name' => '만남 이력 상세 조회', 'route' => 'admin.rotation.history.detail', 'pattern' => 'admin.rotation.history.detail*'],
                            ['name' => '행사별 만남 이력', 'route' => 'admin.rotation.history.event', 'pattern' => 'admin.rotation.history.event'],
                            ['name' => '손익분기 계산기', 'route' => 'admin.rotation.bep.index', 'pattern' => 'admin.rotation.bep*'],
                            ['name' => 'N빵 계산기', 'route' => 'admin.rotation.split.index', 'pattern' => 'admin.rotation.split*'],
                        ],
                    ],
                ],
            ],
            self::Finance->value => [
                'name'     => '정산',
                'icon'     => 'report-money',
                'pattern'  => 'admin.finance*',
                'children' => [
                    // 행사별 매출 (결제 합계 · 수수료 · 페이백 · 비용 · 순이익)
                    ['name' => '행사별 매출', 'route' => 'admin.finance.revenue.current', 'pattern' => ['admin.finance.event.revenue*', 'admin.finance.event.costs*', 'admin.finance.revenue*']],
                    // 손익 현황 (종료된 행사 순이익 합계 - 운영 지출 = 최종 순이익, 월 · 연 · 기간)
                    ['name' => '손익 현황', 'route' => 'admin.finance.monthlyRevenue.index', 'pattern' => 'admin.finance.monthlyRevenue*'],
                ],
            ],
            self::Manual->value => [
                'name'     => '사용 설명서',
                'icon'     => 'book',
                'pattern'  => 'admin.manual*',
                'children' => [
                    ['name' => '핵심 요약 (순서도)', 'route' => 'admin.manual.summary', 'pattern' => 'admin.manual.summary*'],
                    ['name' => '전체 사용 설명서', 'route' => 'admin.manual', 'pattern' => 'admin.manual'],
                ],
            ],
            // 개발자용 문서 (운영 사용법이 아닌 코드·구조 설명). 문서가 늘면 children 에 추가한다.
            self::Dev->value => [
                'name'     => '개발 문서',
                'icon'     => 'code',
                'pattern'  => 'admin.dev*',
                'children' => [
                    ['name' => '실시간(WebSocket) 가이드', 'route' => 'admin.dev.realtime', 'pattern' => 'admin.dev.realtime*'],
                ],
            ],
            self::Admin->value => [
                'name'     => '관리자',
                'icon'     => 'user-cog',
                'pattern'  => 'admin*',
                'children' => [
                    ['name' => '관리자 목록', 'route' => 'admin.index', 'pattern' => 'admin.index*'],
                    [
                        'name'     => '권한 관리',
                        'pattern'  => 'admin.role*',
                        'children' => [
                            ['name' => '권한 목록', 'route' => 'admin.role.index', 'pattern' => 'admin.role.index*'],
                            ['name' => '페이지 권한 목록', 'route' => 'admin.role.route.index', 'pattern' => 'admin.role.route.index*'],
                        ],
                    ],
                ],
            ],
            self::Settings->value => [
                'name'     => '설정',
                'icon'     => 'settings',
                'pattern'  => 'admin.settings*',
                'children' => [
                    ['name' => '아이콘', 'route' => 'admin.settings.icons', 'pattern' => 'admin.settings.icons*'],
                    ['name' => 'K6 부하 테스트', 'route' => 'admin.settings.k6.index', 'pattern' => 'admin.settings.k6.index*'],
                    ['name' => '일반', 'route' => 'admin.settings.general', 'pattern' => 'admin.settings.general*'],
                    ['name' => '보안', 'route' => 'admin.settings.security', 'pattern' => 'admin.settings.security*'],
                    [
                        'name'     => '알림',
                        'pattern'  => 'admin.settings.notifications*',
                        'children' => [
                            ['name' => '이메일', 'route' => 'admin.settings.notifications.email', 'pattern' => 'admin.settings.notifications.email*'],
                            ['name' => 'SMS', 'route' => 'admin.settings.notifications.sms', 'pattern' => 'admin.settings.notifications.sms*'],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function info(): array
    {
        return self::menuDefinitions()[$this->value];
    }

    public static function menuPath(?string $routeName = null, ?string $path = null): array
    {
        $routeName ??= (string) request()->route()?->getName();
        $path ??= trim((string) request()->path(), '/');

        $bestMenuPath = [];

        foreach (self::menuDefinitions() as $menuDefinition) {
            $matchedMenuPath = self::findMenuPath($menuDefinition, $routeName, $path);

            // 더 깊은 메뉴일수록 더 구체적인 현재 페이지 경로다.
            if ($matchedMenuPath !== null && count($matchedMenuPath) > count($bestMenuPath)) {
                $bestMenuPath = $matchedMenuPath;
            }
        }

        return $bestMenuPath;
    }

    private static function findMenuPath(array $menuDefinition, string $routeName, string $path, array $currentPath = []): ?array
    {
        if (! self::matchesMenuItem($menuDefinition, $routeName, $path)) {
            return null;
        }

        // 현재 메뉴를 경로에 넣고, 자식 메뉴가 더 맞으면 그 경로로 교체한다.
        $currentPath[] = [
            'name'  => $menuDefinition['name'],
            'route' => $menuDefinition['route'] ?? null,
        ];

        $bestChildPath = $currentPath;

        foreach ($menuDefinition['children'] ?? [] as $childMenu) {
            $childPath = self::findMenuPath($childMenu, $routeName, $path, $currentPath);

            // 자식 메뉴가 더 구체적으로 맞는 경우, 현재 경로보다 자식 경로를 사용한다.
            if ($childPath !== null && count($childPath) > count($bestChildPath)) {
                $bestChildPath = $childPath;
            }
        }

        return $bestChildPath;
    }

    private static function matchesMenuItem(array $menuDefinition, string $routeName, string $path): bool
    {
        $pattern = $menuDefinition['pattern'] ?? null;

        if ($pattern === null) {
            return false;
        }

        // pattern 은 문자열 또는 배열(여러 패턴 중 하나라도 일치). Str::is 는 배열을 그대로 지원한다.
        // route name 기준과 실제 URL 기준을 둘 다 허용한다.
        return Str::is($pattern, $routeName)
            || Str::is($pattern, $path)
            || Str::is(is_array($pattern) ? array_map(fn ($p) => ltrim($p, '/'), $pattern) : ltrim($pattern, '/'), $path)
            || Str::is(is_array($pattern) ? array_map(fn ($p) => '/' . $p, $pattern) : '/' . $pattern, $path);
    }
}
