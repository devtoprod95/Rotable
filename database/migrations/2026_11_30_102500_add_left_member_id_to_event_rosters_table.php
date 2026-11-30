<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 체크인 명단에 "이탈 당시 연결된 회원" 을 남긴다.
 *
 * 이탈(환불) 처리하면 번호표를 비워 재사용할 수 있게 하는데, 그러면 번호표로 이어지던 명단 ↔ 회원 연결이 끊긴다.
 * 이탈한 사람의 회원 상세보기를 계속 볼 수 있도록 회원 id 를 따로 보관한다.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('event_rosters', 'left_member_id')) {
            Schema::table('event_rosters', function (Blueprint $table) {
                $table->unsignedBigInteger('left_member_id')->nullable()->after('rotation_table_id')
                    ->comment('이탈 처리 당시 연결된 회원 (members.id). 이탈하지 않았거나 입장등록 전이면 null');

                $table->foreign('left_member_id', 'event_rosters_left_member_foreign')
                    ->references('id')->on('members')->onUpdate('cascade')->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('event_rosters', 'left_member_id')) {
            Schema::table('event_rosters', function (Blueprint $table) {
                $table->dropForeign('event_rosters_left_member_foreign');
                $table->dropColumn('left_member_id');
            });
        }
    }
};
