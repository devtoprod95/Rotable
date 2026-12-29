<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * 체크인 명단 1건.
 *
 * - 행사(회차)별로 "신청자"를 닉네임·플랫폼·성별로 미리 적어 두고, 당일 참석(체크인)을 표시한다.
 * - 문토/프립 신청자는 전화번호를 알 수 없으므로 번호 기반 연동(입장 제한·자동 체크인)은 하지 않는다.
 *   회원(members)과 자동으로 연결되지 않는 독립 목록이다.
 * - checked_in_at: 당일 참석(체크인) 시각. null 이면 미참석(노쇼).
 *
 * @property int         $id
 * @property int         $event_id
 * @property string|null $name       닉네임(플랫폼 신청 닉네임)
 * @property string|null $gender     M|F
 * @property string      $platform   munto|frip
 * @property string      $pay_type   N=정가 | E=얼리버드 | F=무료 | T=계좌이체
 * @property int|null    $paid_amount 계좌이체(T)로 받은 결제 금액(원). 계좌이체가 아니면 null (금액은 행사 참가비로 계산)
 * @property int|null    $height     키(cm) — 상세페이지 명단 자동 채움용
 * @property int|null    $birth_year 출생연도(4자리) — 상세페이지 명단 자동 채움용
 * @property string|null $job        직업 — 상세페이지 명단 자동 채움용
 * @property string|null $merit      장점 — 상세페이지 명단 표시용
 * @property int|null    $ticket_no  번호표 숫자(같은 행사·같은 성별 안에서 유일). null=미배정
 * @property-read RotationSeat|null $seat  기준(홈) 좌석 — 테이블은 여기에만 저장한다 (체크인 시 생성)
 * @property int|null    $left_member_id    이탈 처리 당시 연결된 회원 (members.id)
 * @property array|null  $left_snapshot     이탈 처리 직전 상태 (원복용)
 * @property \Illuminate\Support\Carbon|null $checked_in_at
 */
class EventRoster extends Model
{
    protected $table = 'event_rosters';

    public const PAY_NORMAL     = 'N'; // 정가 결제
    public const PAY_EARLY_BIRD = 'E'; // 얼리버드 결제 (선착순)
    public const PAY_FREE       = 'F'; // 무료 참가 (결제 없음)
    public const PAY_TRANSFER   = 'T'; // 계좌이체 (플랫폼 거치지 않음 — 수수료·페이백 없음, 금액은 paid_amount)

    /** @var list<string> */
    protected $fillable = [
        'event_id',
        'name',
        'gender',
        'height',
        'birth_year',
        'job',
        'merit',
        'platform',
        'pay_type',
        'paid_amount',
        'ticket_no',
        'left_member_id',
        'left_snapshot',
        'checked_in_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'ticket_no'     => 'integer',
            'height'        => 'integer',
            'birth_year'    => 'integer',
            'paid_amount'   => 'integer',
            'left_snapshot' => 'array',
        ];
    }

    /**
     * 소속 행사(회차).
     *
     * @return BelongsTo<EventRound, EventRoster>
     */
    public function eventRound(): BelongsTo
    {
        return $this->belongsTo(EventRound::class, 'event_id');
    }

    /**
     * 기준(홈) 좌석. 체크인하면 생기고, 입장등록하면 회원이 연결된다. 테이블은 이 좌석에만 저장한다.
     *
     * @return HasOne<RotationSeat>
     */
    public function seat(): HasOne
    {
        return $this->hasOne(RotationSeat::class, 'event_roster_id');
    }

    /**
     * 기준(홈) 테이블 id. 좌석이 없으면 null. (seat 관계를 미리 불러 두면 쿼리 없이 읽는다)
     */
    public function homeTableId(): ?int
    {
        $id = $this->seat?->rotation_table_id;

        return $id !== null ? (int) $id : null;
    }

    /**
     * 결제 유형 선택지.
     *
     * @return array<string, string>
     */
    public static function payTypeOptions(): array
    {
        return [
            self::PAY_NORMAL     => '정가',
            self::PAY_EARLY_BIRD => '얼리버드',
            self::PAY_FREE       => '무료',
            self::PAY_TRANSFER   => '계좌이체',
        ];
    }

    /** @return array<string, string> */
    public static function payTypeBadgeClasses(): array
    {
        return [
            self::PAY_NORMAL     => 'bg-secondary-lt',
            self::PAY_EARLY_BIRD => 'bg-purple-lt',
            self::PAY_FREE       => 'bg-teal-lt',
            self::PAY_TRANSFER   => 'bg-indigo-lt',
        ];
    }

    /**
     * 이 결제 유형이 페이백을 받을 수 있는지. 무료(돌려줄 돈 없음)·계좌이체(플랫폼 정책 밖)는 페이백이 없다.
     */
    public static function payTypeAllowsPayback(?string $payType): bool
    {
        return ! in_array($payType, [self::PAY_FREE, self::PAY_TRANSFER], true);
    }

    /**
     * 페이백을 받을 수 있는 사람인지. (payTypeAllowsPayback 과 같은 기준)
     */
    public function allowsPayback(): bool
    {
        return self::payTypeAllowsPayback($this->pay_type);
    }

    /**
     * 계좌이체로 결제했는지. (플랫폼 수수료 없음, 결제 금액은 paid_amount)
     */
    public function isTransfer(): bool
    {
        return $this->pay_type === self::PAY_TRANSFER;
    }

    /**
     * 얼리버드로 결제했는지.
     */
    public function isEarlyBird(): bool
    {
        return $this->pay_type === self::PAY_EARLY_BIRD;
    }

    /**
     * 무료 참가인지.
     */
    public function isFree(): bool
    {
        return $this->pay_type === self::PAY_FREE;
    }

    /**
     * 페이백을 받을 수 있는 사람만. (allowsPayback() 과 같은 기준)
     *
     * @param \Illuminate\Database\Eloquent\Builder<EventRoster> $query
     */
    public function scopePaybackEligible(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->whereNotIn('pay_type', [self::PAY_FREE, self::PAY_TRANSFER]);
    }

    /**
     * 이탈(환불) 처리 여부. 체크인은 남아 있는데 번호표가 비워진 상태로 판단한다.
     * (체크인하면 번호표가 반드시 배정되고, 체크인 취소 시에는 체크인 시각도 함께 지워지므로 이 조합은 이탈뿐이다)
     */
    public function isLeft(): bool
    {
        return $this->checked_in_at !== null && $this->ticket_no === null;
    }

    /**
     * 이탈(환불) 처리된 사람을 뺀다. (isLeft() 와 같은 기준)
     *
     * @param \Illuminate\Database\Eloquent\Builder<EventRoster> $query
     */
    public function scopeNotLeft(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->where(fn ($q) => $q->whereNull('checked_in_at')->orWhereNotNull('ticket_no'));
    }

    /**
     * 체크인(참석) 여부.
     */
    public function isCheckedIn(): bool
    {
        return $this->checked_in_at !== null;
    }

    /**
     * 이 사람의 페이백 정보. 대상이 아니면 null.
     *
     * @return HasOne<EventPayback>
     */
    public function payback(): HasOne
    {
        return $this->hasOne(EventPayback::class, 'event_roster_id');
    }
}
