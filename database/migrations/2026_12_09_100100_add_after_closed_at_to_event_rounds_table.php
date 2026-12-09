<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * event_rounds.after_closed_at 추가 — 1:1 애프터 선택 마감 시각.
 *
 *  - null : 애프터 선택이 열려 있거나 아직 열리지 않음(마지막 턴 전)
 *  - 값   : 관리자가 선택을 마감한 시각. 이후 참가자 화면에 상호 선택한 상대 번호가 공개된다.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('event_rounds', 'after_closed_at')) {
            Schema::table('event_rounds', function (Blueprint $table) {
                $table->timestamp('after_closed_at')
                    ->nullable()
                    ->after('closed_at')
                    ->comment('1:1 애프터 선택 마감 시각. 값이 있으면 선택 불가 + 상호 선택 번호 공개');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('event_rounds', 'after_closed_at')) {
            Schema::table('event_rounds', function (Blueprint $table) {
                $table->dropColumn('after_closed_at');
            });
        }
    }
};
