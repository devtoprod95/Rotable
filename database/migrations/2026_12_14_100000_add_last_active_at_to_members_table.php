<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * members 테이블에 "회원이 마지막으로 화면을 사용한(요청한) 시각"을 더한다.
 *
 * - null 이면 기록 전. 로그인한 회원의 요청마다 갱신하되, 부하를 줄이려고 1분 단위로만 쓴다.
 * - 관리자가 "회원으로 로그인"한 경우에는 기록하지 않는다.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->timestamp('last_active_at')->nullable()->after('last_login_at')->comment('회원이 마지막으로 활동한 시각 (null=기록 없음, 1분 단위 갱신, 관리자 대리 로그인은 제외)');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn('last_active_at');
        });
    }
};
