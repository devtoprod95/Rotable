<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 행사 종료(X) 시각을 기록한다.
 *
 * - closed_at : "매칭 종료"(수동) 또는 오전 9시 자동 마감으로 종료(X)된 시각. 종료 전이면 null.
 * - "종료 되돌리기"를 하면 비우고, 다시 종료하면 새로 기록한다.
 * - 이 컬럼이 생기기 전에 종료된 행사는 값이 없다. (과거 시각을 알 수 없어 채우지 않는다)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('event_rounds', 'closed_at')) {
            Schema::table('event_rounds', function (Blueprint $table) {
                $table->timestamp('closed_at')->nullable()->after('voting_opened_at')
                    ->comment('행사 종료(X) 시각 (매칭 종료 수동/자동). 종료 전이거나 종료 되돌리기 후면 null');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('event_rounds', 'closed_at')) {
            Schema::table('event_rounds', function (Blueprint $table) {
                $table->dropColumn('closed_at');
            });
        }
    }
};
