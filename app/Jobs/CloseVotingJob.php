<?php

namespace App\Jobs;

use App\Services\Rotation\SeatingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * 1:1 매칭 종료 예약 시각에 행사를 종료(X)로 전환한다. (지연 실행)
 *
 * 예약이 바뀌었거나 이미 종료된 경우 SeatingService::closeIfDue 가 아무것도 하지 않는다.
 * 큐가 늦거나 유실돼도 rotation:close-pending(1분 주기)이 같은 메서드로 보완한다.
 */
class CloseVotingJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $eventId)
    {
    }

    public function handle(SeatingService $seatingService): void
    {
        $seatingService->closeIfDue($this->eventId);
    }
}
