<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 1:1 소개팅 애프터 선택. 회원 1명이 이성 1명을 확정 선택하며 수정할 수 없다.
 */
class EventAfter extends Model
{
    protected $table = 'event_afters';

    /** @var list<string> */
    protected $fillable = [
        'event_id',
        'member_id',
        'target_id',
    ];

    /**
     * @return BelongsTo<EventRound, EventAfter>
     */
    public function eventRound(): BelongsTo
    {
        return $this->belongsTo(EventRound::class, 'event_id');
    }

    /**
     * 애프터를 선택한 회원.
     *
     * @return BelongsTo<Member, EventAfter>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    /**
     * 선택받은 회원.
     *
     * @return BelongsTo<Member, EventAfter>
     */
    public function target(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'target_id');
    }
}
