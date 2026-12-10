<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * event_rosters 에 계좌이체 결제 금액(paid_amount)을 더하고, 결제 유형에 T(계좌이체)를 추가한다.
 *
 * - 계좌이체(T)는 플랫폼을 거치지 않아 사람마다 받은 금액이 달라, 행사 참가비(event_rounds.fee_prices)로 계산하지 않고 여기에 적는다.
 * - 계좌이체가 아닌 사람은 null 이다. (금액은 행사 참가비로 계산하고, 페이백 대상은 event_paybacks.paid_amount 를 쓴다)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_rosters', function (Blueprint $table) {
            $table->char('pay_type', 1)->default('N')->comment('결제 유형: N=정가, E=얼리버드, F=무료, T=계좌이체')->change();
            $table->unsignedInteger('paid_amount')
                ->nullable()
                ->after('pay_type')
                ->comment('계좌이체(T) 결제 금액(원). T 가 아니면 null');
        });
    }

    public function down(): void
    {
        // 계좌이체는 되돌린 뒤 없는 값이므로 정가(N)로 돌린다.
        DB::table('event_rosters')->where('pay_type', 'T')->update(['pay_type' => 'N']);

        Schema::table('event_rosters', function (Blueprint $table) {
            $table->dropColumn('paid_amount');
            $table->char('pay_type', 1)->default('N')->comment('결제 유형: N=정가, E=얼리버드, F=무료')->change();
        });
    }
};
