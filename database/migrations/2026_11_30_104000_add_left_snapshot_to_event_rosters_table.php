<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 이탈(환불) 처리를 원복하려고 처리 직전 상태를 남긴다.
 *
 * left_snapshot (json): {ticket_no, table_id, refund_rate, prev_payback_rate}
 *  - ticket_no         : 이탈 전 번호표
 *  - table_id          : 이탈 전 기준(홈) 테이블 (rotation_tables.id)
 *  - refund_rate       : 이탈 처리로 환불 입금 완료를 만들었으면 그 비율, 환불을 건드리지 않았으면 null
 *  - prev_payback_rate : 처리 전에 있던 페이백 비율 (없었으면 null)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('event_rosters', 'left_snapshot')) {
            Schema::table('event_rosters', function (Blueprint $table) {
                $table->json('left_snapshot')->nullable()->after('left_member_id')
                    ->comment('이탈 처리 직전 상태 (원복용): ticket_no, table_id, refund_rate, prev_payback_rate');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('event_rosters', 'left_snapshot')) {
            Schema::table('event_rosters', function (Blueprint $table) {
                $table->dropColumn('left_snapshot');
            });
        }
    }
};
