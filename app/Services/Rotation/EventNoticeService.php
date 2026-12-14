<?php

namespace App\Services\Rotation;

use App\Models\EventRound;

/**
 * 참가자 채팅방(오픈채팅 등)에 올리는 행사 공지 안내 문구 생성.
 *
 * - 시작 시간은 행사(event_rounds.event_time)에서 자동으로 채운다.
 * - 행사 타입(와인파티 / 1:1 소개팅)에 따라 진행 안내·사용법 사전 안내·매너 문구가 달라진다.
 */
class EventNoticeService
{
    /** 행사 장소 기본값 (화면에서 수정 가능) */
    public const DEFAULT_PLACE = '서울특별시 강남구 역삼동 697-13, B1 (공간나인 선릉점)';

    /**
     * 선택할 수 있는 장소 목록. (이 밖의 장소는 화면에서 직접 입력한다)
     * 첫 번째가 기본값(DEFAULT_PLACE)이다. 장소가 늘면 여기에만 추가한다.
     *
     * @var list<string>
     */
    public const PLACES = [
        self::DEFAULT_PLACE,
        '서울 강남구 선릉로82길 23 3층 (브롱스 선릉점)',
    ];

    /**
     * 공지 문구를 만든다.
     *
     * @param  string|null  $place  장소. 비어 있으면 기본 장소를 사용한다.
     */
    public function build(EventRound $event, ?string $place = null): string
    {
        $place    = trim((string) $place) !== '' ? trim((string) $place) : self::DEFAULT_PLACE;
        $isOne    = $event->isOneToOne();
        $startAt  = $event->event_time ? $event->event_time->format('H:i') : '시간 미정';
        // 입장 가능 시간은 시작 10분 전부터로 안내한다.
        $entryAt  = $event->event_time ? $event->event_time->copy()->subMinutes(10)->format('H:i') : '시간 미정';

        $lines = [
            '[공지 안내]',
            '안녕하세요, 로테이블에 참여해 주셔서 감사합니다 😊',
            '행사 관련 안내드리니 꼭 확인 부탁드려요!',
            '',
            '━━━━━━━━━━━━━━',
            '🚨🚨 [필수] 오시기 전에 1분만 꼭 봐주세요! 🚨🚨',
            $isOne ? '📱 사용법 그림 안내 + 직접 해보기' : '📱 사용법 그림 안내',
            '👉 ' . route('public.usage', ['type' => $isOne ? 'solo' : 'wine']),
            '✅ 앱 설치 필요 없어요 (현장 QR로 바로 시작)',
            '━━━━━━━━━━━━━━',
            '',
            '📍 장소: ' . $place,
            '🚪 입장 가능 시간: ' . $entryAt . ' 부터 (너무 일찍 오시면 입장이 어려울 수 있어요!)',
            '🕖 시작 시간: ' . $startAt . ' (원활한 진행을 위해 지각하지 않게 부탁드려요!)',
            '🚇 교통: 선릉역 근처 / 전용 주차가 없어 대중교통 이용 권장드려요',
            '',
            '👔 남성 준비물: 신분증, 사원증(명함) 또는 재직 증명 서류',
            '👗 여성 준비물: 신분증',
            '',
            '📱 진행 안내',
            '',
            '✅ 모든 진행은 휴대폰으로 해요. 배터리 넉넉히 챙겨 주세요!',
        ];

        if ($isOne) {
            $lines[] = '✅ 1:1로 마주 앉아 대화하고, 끝나면 비밀 선택해요.';
            $lines[] = '✅ 퇴실 후 10분 안에 매칭 결과가 나와요.';
            $lines[] = '✅ 다과·음료가 제공돼요.';
        } else {
            $lines[] = '✅ 2차 자유 대화 시간까지 추가 비용 없어요.';
        }

        $lines[] = '';
        $lines[] = '🤝 함께 지켜요';
        $lines[] = '';
        $lines[] = '✅ 서로 존중하며 매너 있게 대화해 주세요.';
        $lines[] = $isOne
            ? '✅ 진행을 방해하면 퇴장될 수 있어요.'
            : '✅ 과음으로 인한 난동 시 퇴장될 수 있어요.';
        $lines[] = '✅ 시설·집기 파손 시 배상 책임이 있어요.';

        $lines[] = '';
        $lines[] = '📞 문의 / 지각·불참 시: 따로 DM 부탁드려요';
        $lines[] = '';
        $lines[] = '로테이블에서 좋은 인연 만나시길 응원할게요 💘';

        return implode("\n", $lines);
    }
}
