<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 운영 지출 테이블. (광고비 · 구독료 · 소모품처럼 특정 행사에 묶이지 않는 지출)
 *
 * - 월별 매출 화면에서 최종 매출 = 행사 순이익 합계 - 운영 지출 합계 를 계산할 때 쓴다.
 * - 행사에 묶인 비용(대관비 등)은 event_costs 에 둔다. 같은 지출을 양쪽에 넣지 않는다.
 * - 어느 달의 지출인지는 spent_on(지출일)로 계산한다. 월 컬럼을 따로 두지 않는다.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('finance_expenses')) {
            Schema::create('finance_expenses', function (Blueprint $table) {
                $table->id();
                $table->date('spent_on')->comment('지출일 (이 날짜의 달에 집계)');
                $table->string('category', 20)->comment('분류 (FinanceExpense::CATEGORIES 중 하나)');
                $table->string('name', 50)->comment('지출 항목명');
                $table->unsignedInteger('amount')->default(0)->comment('금액(원)');
                $table->string('memo', 200)->nullable()->comment('메모');

                $table->timestamps();
                $table->comment('운영 지출 (행사에 묶이지 않는 지출)');

                $table->index('spent_on', 'finance_expenses_spent_on_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_expenses');
    }
};
