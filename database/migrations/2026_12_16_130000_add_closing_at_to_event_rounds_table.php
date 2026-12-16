<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * event_rounds.closing_at 추가 — 1:1 매칭 종료 예약 시각(결과 발표 시각).
 *
 *  - null : 종료 예약 없음
 *  - 값   : 관리자가 "매칭 종료"를 눌러 예약된 자동 종료(X) 시각. (누른 시각 + 10분)
 *           그동안 회원은 마지막 상대 선택을 마무리하고, 시각이 되면 종료(X)로 전환돼 결과가 공개된다.
 *           실제 종료 시각은 closed_at 에 따로 기록되며, 종료되면 이 값은 비운다.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('event_rounds', 'closing_at')) {
            Schema::table('event_rounds', function (Blueprint $table) {
                $table->timestamp('closing_at')
                    ->nullable()
                    ->after('after_closed_at')
                    ->comment('1:1 매칭 종료 예약(결과 발표) 시각. 값이 있으면 이 시각에 자동으로 종료(X). 종료되면 비움');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('event_rounds', 'closing_at')) {
            Schema::table('event_rounds', function (Blueprint $table) {
                $table->dropColumn('closing_at');
            });
        }
    }
};
