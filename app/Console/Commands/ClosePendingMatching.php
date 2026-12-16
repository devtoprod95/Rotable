<?php

namespace App\Console\Commands;

use App\Models\EventRound;
use App\Services\Rotation\SeatingService;
use Illuminate\Console\Command;

class ClosePendingMatching extends Command
{
    protected $signature   = 'rotation:close-pending';
    protected $description = '매칭 종료가 예약된(closing_at) 행사 중 예약 시각이 지난 행사를 종료(X)로 전환한다. (지연 Job 의 안전망)';

    public function __construct(protected SeatingService $seatingService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $ids = EventRound::query()
            ->whereNotNull('closing_at')
            ->where('closing_at', '<=', now())
            ->where('status', '!=', EventRound::STATUS_CLOSED)
            ->pluck('id');

        foreach ($ids as $id) {
            if ($this->seatingService->closeIfDue((int) $id)) {
                channelLog(
                    message: "[rotation:close-pending] 행사(id={$id}) 예약된 매칭 종료 실행",
                    channel: 'cron',
                );
            }
        }

        return self::SUCCESS;
    }
}
