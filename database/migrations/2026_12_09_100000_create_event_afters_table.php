<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * 1:1 소개팅 애프터 선택 테이블.
     * - 마지막 로테이션에서 회원이 이성 1명을 확정 선택한다. (매칭 투표 event_votes 와 별개)
     * - (event_id, member_id) 가 유일하다. 1인 1건이며 선택 후 수정·삭제 경로가 없다.
     * - 서로를 선택한 쌍만 번호를 교환한다. 번호는 복사하지 않고 members.phone 을 읽는다.
     */
    public function up(): void
    {
        if (! Schema::hasTable('event_afters')) {
            Schema::create('event_afters', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('event_id')->comment('event_rounds.id (어느 행사에서의 애프터 선택인지)');
                $table->unsignedBigInteger('member_id')->comment('members.id (애프터를 선택한 회원)');
                $table->unsignedBigInteger('target_id')->comment('members.id (선택받은 회원)');

                $table->timestamps();
                $table->comment('1:1 소개팅 애프터 선택 (1인 1명, 수정 불가)');

                $table->index('event_id');
                $table->index('target_id');
                $table->unique(['event_id', 'member_id'], 'event_afters_event_member_unique');

                $table->foreign('event_id')->references('id')->on('event_rounds')->onUpdate('cascade')->onDelete('cascade');
                $table->foreign('member_id')->references('id')->on('members')->onUpdate('cascade')->onDelete('cascade');
                $table->foreign('target_id')->references('id')->on('members')->onUpdate('cascade')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_afters');
    }
};
