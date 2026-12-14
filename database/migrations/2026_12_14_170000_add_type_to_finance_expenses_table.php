<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 운영 지출에 방향(지출 - / 수입 +)을 추가한다.
 *
 * - 금액(amount)은 그대로 0 이상으로 두고, 더할지 뺄지는 type 하나로만 정한다. (부호를 금액에 섞지 않는다)
 * - 기존 행은 모두 지출(O)로 둔다.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('finance_expenses', 'type')) {
            Schema::table('finance_expenses', function (Blueprint $table) {
                $table->char('type', 1)->default('O')->after('spent_on')->comment('방향: O=지출(-, 최종 순이익에서 뺌), I=수입(+, 최종 순이익에 더함)');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('finance_expenses', 'type')) {
            Schema::table('finance_expenses', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }
};
