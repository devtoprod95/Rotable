<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class EventRound extends Model
{
    /** @use HasFactory<\Database\Factories\EventRoundFactory> */
    use HasFactory;

    /** 타입 */
    public const TYPE_WINE = 'wine'; // 와인파티
    public const TYPE_ONE  = 'one';  // 1:1

    /** 상태 */
    public const STATUS_PENDING  = 'P'; // 대기
    public const STATUS_STARTED  = 'S'; // 진행
    public const STATUS_VOTING   = 'V'; // 투표중
    public const STATUS_CLOSED   = 'X'; // 종료

    /** 플랫폼 수수료율 기본값(%). 행사에 따로 정하지 않은 플랫폼은 이 값으로 계산한다. */
    public const DEFAULT_PLATFORM_FEE_RATE = 20;

    /**
     * 타입 셀렉트 옵션.
     *
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return [
            self::TYPE_ONE  => '1:1 소개팅',
            self::TYPE_WINE => '와인파티',
        ];
    }

    /**
     * 종료 시각 표기: "26.11.29(토) 22:12". 종료 전이면 null.
     */
    public function closedAtLabel(): ?string
    {
        if ($this->closed_at === null) {
            return null;
        }
        $weekdays = ['일', '월', '화', '수', '목', '금', '토'];

        return $this->closed_at->format('y.n.j') . '(' . $weekdays[$this->closed_at->dayOfWeek] . ') ' . $this->closed_at->format('H:i');
    }

    /**
     * 상태 셀렉트 옵션. (상세 수정에서 사용)
     *
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => '대기',
            self::STATUS_STARTED => '진행',
            self::STATUS_VOTING  => '매칭중',
            self::STATUS_CLOSED  => '종료',
        ];
    }

    protected $table = 'event_rounds';

    /** @var list<string> */
    protected $fillable = ['title', 'type', 'status', 'event_time', 'voting_opened_at', 'closed_at', 'after_closed_at', 'closing_at', 'review_gate_enabled', 'drink_enabled', 'fee_prices', 'early_bird_rates', 'platform_fee_rates', 'current_round', 'rotation_limit', 'created_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_time'          => 'datetime',
            'voting_opened_at'    => 'datetime',
            'closed_at'           => 'datetime',
            'after_closed_at'     => 'datetime',
            'closing_at'          => 'datetime',
            'review_gate_enabled' => 'boolean',
            'drink_enabled'       => 'boolean',
            'fee_prices'          => 'array',
            'early_bird_rates'    => 'array',
            'platform_fee_rates'  => 'array',
            'current_round'       => 'integer',
            'rotation_limit'      => 'integer',
        ];
    }

    /**
     * 이 회차로 입장/등록한 회원들.
     *
     * @return HasMany<Member>
     */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class, 'event_id');
    }

    /**
     * 이 회차의 체크인 명단(닉네임·플랫폼·성별).
     *
     * @return HasMany<EventRoster>
     */
    public function rosters(): HasMany
    {
        return $this->hasMany(EventRoster::class, 'event_id');
    }

    /**
     * 이 행사를 생성한 관리자.
     *
     * @return BelongsTo<Admin, EventRound>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    /**
     * 이 회차의 음료 선택지. (1:1 소개팅) 가나다(이름) 순.
     *
     * @return HasMany<EventDrink>
     */
    public function drinks(): HasMany
    {
        return $this->hasMany(EventDrink::class, 'event_id')->orderBy('name')->orderBy('id');
    }

    /**
     * 이 회차의 페이백 대상.
     *
     * @return HasMany<EventPayback>
     */
    public function paybacks(): HasMany
    {
        return $this->hasMany(EventPayback::class, 'event_id');
    }

    /**
     * 이 회차의 비용 항목. 입력 순.
     *
     * @return HasMany<EventCost>
     */
    public function costs(): HasMany
    {
        return $this->hasMany(EventCost::class, 'event_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * 이 회차의 로테이션 테이블들.
     *
     * @return HasMany<RotationTable>
     */
    public function rotationTables(): HasMany
    {
        return $this->hasMany(RotationTable::class, 'event_id');
    }

    /**
     * 이 회차의 로테이션 기준(홈) 좌석들. (회원당 1행)
     *
     * @return HasMany<RotationSeat>
     */
    public function rotationSeats(): HasMany
    {
        return $this->hasMany(RotationSeat::class, 'event_id');
    }

    /**
     * 이 회차에서 오간 메시지들.
     *
     * @return HasMany<Message>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'event_id');
    }

    /**
     * 이 회차에서 이루어진 투표들.
     *
     * @return HasMany<Vote>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class, 'event_id');
    }

    /**
     * 이 회차에서 회원이 관리자에게 보낸 요청들.
     *
     * @return HasMany<AdminRequest>
     */
    public function adminRequests(): HasMany
    {
        return $this->hasMany(AdminRequest::class, 'event_id');
    }

    /**
     * 체크인 명단 또는 입장등록 회원 중 이탈자를 제외한 남녀별 평균 나이와 키.
     * 나이는 소개 페이지와 동일하게 올해 연도에서 출생연도를 뺀다.
     *
     * @param  Collection<int, EventRoster>|Collection<int, Member>  $participants
     * @return array{m:array{age:?int, height:?int}, f:array{age:?int, height:?int}}
     */
    public static function participantAverages(Collection $participants): array
    {
        $active   = $participants->reject(fn (EventRoster|Member $person): bool => $person->isLeft());
        $year     = now()->year;
        $averages = [];

        foreach (['m' => Member::GENDER_MALE, 'f' => Member::GENDER_FEMALE] as $key => $gender) {
            $group     = $active->where('gender', $gender);
            $birthYear = $group->avg('birth_year');
            $height    = $group->whereBetween('height', [100, 230])->avg('height');

            $averages[$key] = [
                'age'    => $birthYear !== null ? (int) round($year - $birthYear) : null,
                'height' => $height !== null ? (int) round($height) : null,
            ];
        }

        return $averages;
    }

    /** 종료(X)된 행사에 회원이 접속할 수 있는 기간(일). 행사 일시 기준. */
    public const MEMBER_ACCESS_DAYS = 2;

    /**
     * 회원이 이 행사에 접속할 수 있는 마지막 시각. (행사 일시 + MEMBER_ACCESS_DAYS 일)
     * 종료(X)된 행사에만 적용하며, 진행 중인 행사나 행사 시간이 없으면 null(제한 없음).
     */
    public function memberAccessExpiresAt(): ?\Illuminate\Support\Carbon
    {
        if ($this->status !== self::STATUS_CLOSED || ! $this->event_time) {
            return null;
        }

        return $this->event_time->copy()->addDays(self::MEMBER_ACCESS_DAYS);
    }

    /**
     * 회원 접속 가능 기간이 지났는지 여부.
     */
    public function isMemberAccessExpired(): bool
    {
        $expiresAt = $this->memberAccessExpiresAt();

        return $expiresAt !== null && now()->greaterThanOrEqualTo($expiresAt);
    }

    /**
     * 투표가 자동으로 마감되어야 하는 시각(= 행사 다음 날 오전 9시).
     * 행사 시간이 없으면 null 을 반환한다.
     */
    public function votingClosesAt(): ?\Illuminate\Support\Carbon
    {
        if (! $this->event_time) {
            return null;
        }

        return $this->event_time->copy()->addDay()->setTime(9, 0, 0);
    }

    /**
     * 현재 투표가 열려 있는지 여부. (상태가 매칭중(V)이면 열림)
     *
     * 과거에는 자동 마감 시각(votingClosesAt)까지 함께 따졌으나,
     * 상태(V)만으로 단순 판정한다. 시간에 따른 실제 마감은 스케줄러(CloseVoting)가
     * 상태를 V→X 로 전환하는 것으로 처리한다.
     */
    public function isVotingOpen(): bool
    {
        return $this->status === self::STATUS_VOTING;
    }

    /**
     * 1:1 로테이션 행사인지 여부.
     */
    public function isOneToOne(): bool
    {
        return $this->type === self::TYPE_ONE;
    }

    /**
     * 음료 선택을 쓰는 행사인지 여부. (1:1 소개팅이면서 음료 선택이 켜져 있을 때)
     */
    public function usesDrinks(): bool
    {
        return $this->isOneToOne() && (bool) $this->drink_enabled;
    }

    /**
     * 플랫폼·성별 참가비 정가. 설정하지 않았으면 null.
     */
    public function basePriceFor(?string $platform, ?string $gender): ?int
    {
        $price = $this->fee_prices[(string) $platform][(string) $gender] ?? null;

        return $price !== null ? (int) $price : null;
    }

    /**
     * 플랫폼별 얼리버드 할인율(%). 설정하지 않았으면 0.
     */
    public function earlyBirdRateFor(?string $platform): int
    {
        return (int) ($this->early_bird_rates[(string) $platform] ?? 0);
    }

    /**
     * 플랫폼 수수료율(%). 설정하지 않았으면 기본값(DEFAULT_PLATFORM_FEE_RATE).
     */
    public function platformFeeRateFor(?string $platform): int
    {
        return (int) ($this->platform_fee_rates[(string) $platform] ?? self::DEFAULT_PLATFORM_FEE_RATE);
    }

    /**
     * 실제 결제 금액. 얼리버드 적용자는 정가에서 그 플랫폼의 할인율만큼 뺀다. (원 단위 내림)
     */
    public function paidPriceFor(?string $platform, ?string $gender, bool $earlyBird): ?int
    {
        $base = $this->basePriceFor($platform, $gender);
        if ($base === null || ! $earlyBird) {
            return $base;
        }

        return intdiv($base * (100 - $this->earlyBirdRateFor($platform)), 100);
    }

    /**
     * 참가자가 지금 매칭(투표) 선택을 하거나 수정할 수 있는지 여부.
     *
     * - 1:1(one): 로테이션 진행(S)·매칭중(V) 동안 종료(X) 전까지 자유롭게 선택/수정.
     *   관리자가 "매칭종료"를 누르는 시점(X 전환)까지가 마감이며, 자동 9시 마감은 적용하지 않는다.
     * - 와인파티(wine): 매칭중(V) 동안. (관리자 수동 종료 또는 스케줄러가 X 로 바꾸기 전까지)
     */
    public function isMatchSelectable(): bool
    {
        if ($this->isOneToOne()) {
            return in_array($this->status, [self::STATUS_STARTED, self::STATUS_VOTING], true);
        }

        return $this->isVotingOpen();
    }

    /** 1:1 "매칭 종료"를 누른 뒤 결과 발표까지 기다리는 시간(분). 기본값과 관리자가 고를 수 있는 범위. */
    public const CLOSING_GRACE_MINUTES = 10;
    public const CLOSING_MIN_MINUTES   = 1;
    public const CLOSING_MAX_MINUTES   = 10;

    /**
     * 매칭 종료가 예약되어 결과 발표를 기다리는 중인지 여부. (종료 예약 후 ~ 종료(X) 전)
     */
    public function isClosing(): bool
    {
        return $this->closing_at !== null && $this->status !== self::STATUS_CLOSED;
    }

    /**
     * 결과 발표(자동 종료)까지 남은 초. 예약이 없으면 null, 이미 지났으면 0.
     */
    public function closingRemainingSeconds(): ?int
    {
        if (! $this->isClosing()) {
            return null;
        }

        return max(0, (int) now()->diffInSeconds($this->closing_at, false));
    }

    /**
     * 1:1 애프터 선택이 마감되었는지 여부. (관리자가 마감하면 참가자에게 결과가 공개된다)
     */
    public function isAfterClosed(): bool
    {
        return $this->after_closed_at !== null;
    }

    /**
     * 참가자가 지금 애프터를 선택할 수 있는지 여부.
     *
     * 1:1 이면서, 로테이션 진행(S) 중 마지막 턴에 도달했고, 관리자가 아직 마감하지 않았을 때만 연다.
     *
     * @param  int|null  $tableCount  이미 구한 테이블 수 (없으면 조회)
     */
    public function isAfterSelectable(?int $tableCount = null): bool
    {
        return $this->isOneToOne()
            && $this->status === self::STATUS_STARTED
            && ! $this->isAfterClosed()
            && $this->isLastRound($tableCount);
    }

    /**
     * 이 회차의 애프터 선택들. (1:1)
     *
     * @return HasMany<EventAfter>
     */
    public function afters(): HasMany
    {
        return $this->hasMany(EventAfter::class, 'event_id');
    }

    /**
     * 셀렉트박스 표시용 라벨.
     * 예) "로테이블 와인파티 (2026년 1월 10일 토요일 19:00)"
     */
    public function getLabelAttribute(): string
    {
        $weekdays = ['일요일', '월요일', '화요일', '수요일', '목요일', '금요일', '토요일'];
        $time     = $this->event_time;

        if (! $time) {
            return $this->title;
        }

        $formatted = $time->format('Y') . '/'
            . $time->format('n') . '/'
            . $time->format('j') . ' '
            . $time->format('H:i') . ' '
            . $weekdays[(int) $time->format('w')];

        return "{$this->title} ({$formatted})";
    }

    /* ======================================================================
     | 로테이션 턴 공식 — 턴별 좌석을 저장하지 않고 기준자리 + current_round 로 계산.
     |
     | 규칙(README):
     |  - 1턴은 기준자리 그대로.
     |  - 2턴부터 남자만 table_no 오름차순 다음 테이블로 +1 이동(마지막→첫번째 순환), 여자는 고정.
     |  - 마지막 턴 = maxRound(): 로테이션 횟수(rotation_limit)를 지정했으면 그 턴, 아니면 테이블 수(N턴).
     |    (테이블 수를 넘기면 같은 상대를 다시 만나므로 상한은 테이블 수)
     | 여기서 current_round=0 은 "로테이션 시작 전"을 뜻한다. (관리자가 진행하면 1부터 시작)
     * ==================================================================== */

    /**
     * 주어진 턴(round)에서, 기준 테이블(홈)에 있는 회원이 실제로 앉는 테이블을 계산한다.
     *
     * @param  int                 $round        조회할 턴 (1-based). 0 이하이면 기준 자리 그대로.
     * @param  bool                $isFemale     여자 여부 (여자는 항상 고정).
     * @param  int                 $homeTableNo  기준(홈) 테이블 번호.
     * @param  list<int>           $tableNos     이 행사의 테이블 번호들(오름차순, 중복 없음).
     * @return int 실제 착석 테이블 번호. 매핑 불가 시 기준 테이블 번호를 반환.
     */
    public static function seatedTableNoFor(int $round, bool $isFemale, int $homeTableNo, array $tableNos): int
    {
        $count = count($tableNos);
        if ($count === 0) {
            return $homeTableNo;
        }

        // 여자 고정 / 1턴 이하이면 기준 자리 그대로.
        if ($isFemale || $round <= 1) {
            return $homeTableNo;
        }

        $index = array_search($homeTableNo, $tableNos, true);
        if ($index === false) {
            return $homeTableNo;
        }

        // 2턴부터 남자 +1 이동. (round-1 칸 이동, 마지막→첫번째 순환)
        $nextIndex = ($index + ($round - 1)) % $count;

        return $tableNos[$nextIndex];
    }

    /**
     * 이 행사의 마지막 턴 번호(= 총 로테이션 횟수).
     *
     *  - 로테이션 횟수(rotation_limit)를 지정했으면 그 값, 아니면 테이블 수.
     *  - 테이블 수를 넘길 수 없다. (N턴을 넘기면 남자가 이미 만난 테이블로 다시 돌아감)
     *  - 테이블이 없으면 0.
     *
     * @param  int|null  $tableCount  이미 구한 테이블 수 (없으면 조회)
     */
    public function maxRound(?int $tableCount = null): int
    {
        $tableCount ??= $this->rotationTables()->count();
        if ($tableCount <= 0) {
            return 0;
        }

        $limit = (int) ($this->rotation_limit ?? 0);

        return $limit > 0 ? min($limit, $tableCount) : $tableCount;
    }

    /**
     * 주어진 턴(기본: 현재 턴)이 마지막 턴인지 여부.
     *
     * @param  int|null  $tableCount  이미 구한 테이블 수 (없으면 조회)
     * @param  int|null  $round       판정할 턴 (없으면 current_round)
     */
    public function isLastRound(?int $tableCount = null, ?int $round = null): bool
    {
        $max = $this->maxRound($tableCount);

        return $max > 0 && ($round ?? (int) $this->current_round) >= $max;
    }
}
