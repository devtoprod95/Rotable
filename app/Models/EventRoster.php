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
 * @property string      $pay_type   N=정가 | E=얼리버드 | F=무료
 * @property int|null    $height     키(cm) — 상세페이지 명단 자동 채움용
 * @property int|null    $birth_year 출생연도(4자리) — 상세페이지 명단 자동 채움용
 * @property string|null $job        직업 — 상세페이지 명단 자동 채움용
 * @property string|null $merit      장점 — 상세페이지 명단 표시용
 * @property int|null    $ticket_no  번호표 숫자(같은 행사·같은 성별 안에서 유일). null=미배정
 * @property int|null    $rotation_table_id 체크인 때 지정한 기준(홈) 테이블 (rotation_tables.id)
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
        'ticket_no',
        'rotation_table_id',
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
            'rotation_table_id' => 'integer',
            'left_snapshot'     => 'array',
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
     * 체크인 때 지정한 기준(홈) 테이블.
     *
     * @return BelongsTo<RotationTable, EventRoster>
     */
    public function rotationTable(): BelongsTo
    {
        return $this->belongsTo(RotationTable::class, 'rotation_table_id');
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
        ];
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
