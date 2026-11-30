<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 로테이션 기준(홈) 좌석 — 체크인한 참가자 1명당 1행. 기준 테이블의 유일한 저장소다.
 *
 * - 체크인하면 생긴다. (event_roster_id 연결, member_id 는 아직 없음)
 * - 입장등록하면 member_id 가 채워진다. 로테이션·참가자 화면은 member_id 가 있는 좌석만 쓴다. (scopeRegistered)
 * - 여자는 이 테이블에 고정, 남자는 1턴 출발 테이블이다.
 * - t턴에서 실제 앉는 테이블은 저장하지 않고 EventRound::seatedTableNoFor() 로 계산한다.
 *
 * @property int      $id
 * @property int      $event_id
 * @property int|null $event_roster_id
 * @property int|null $member_id
 * @property int      $rotation_table_id
 */
class RotationSeat extends Model
{
    /** @use HasFactory<\Database\Factories\RotationSeatFactory> */
    use HasFactory;

    protected $table = 'rotation_seats';

    /** @var list<string> */
    protected $fillable = ['event_id', 'event_roster_id', 'member_id', 'rotation_table_id'];

    /**
     * 입장등록한 회원의 좌석만. (로테이션 이동·상대 계산·참가자 화면용)
     *
     * @param \Illuminate\Database\Eloquent\Builder<RotationSeat> $query
     */
    public function scopeRegistered(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->whereNotNull('member_id');
    }

    /**
     * 이 좌석이 속한 행사 회차.
     *
     * @return BelongsTo<EventRound, RotationSeat>
     */
    public function eventRound(): BelongsTo
    {
        return $this->belongsTo(EventRound::class, 'event_id');
    }

    /**
     * 기준(홈) 테이블.
     *
     * @return BelongsTo<RotationTable, RotationSeat>
     */
    public function table(): BelongsTo
    {
        return $this->belongsTo(RotationTable::class, 'rotation_table_id');
    }

    /**
     * 이 좌석에 앉은 사람의 성별. 입장등록했으면 회원 성별, 아니면 체크인 명단의 성별.
     * (roster / member 관계를 미리 불러 두면 쿼리 없이 읽는다)
     */
    public function personGender(): ?string
    {
        return $this->member?->gender ?? $this->roster?->gender;
    }

    /**
     * 체크인 명단.
     *
     * @return BelongsTo<EventRoster, RotationSeat>
     */
    public function roster(): BelongsTo
    {
        return $this->belongsTo(EventRoster::class, 'event_roster_id');
    }

    /**
     * 앉은 회원. (입장등록 전이면 null)
     *
     * @return BelongsTo<Member, RotationSeat>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }
}
