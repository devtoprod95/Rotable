<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 기준(홈) 테이블을 rotation_seats 한 곳에서만 관리한다.
 *
 * 이전에는 체크인 명단(event_rosters.rotation_table_id)과 좌석(rotation_seats.rotation_table_id)에 테이블이 따로 저장돼
 * 한쪽만 바뀌면 서로 어긋났다. 이제 좌석이 유일한 저장소다.
 *  - 체크인하면 좌석이 생긴다. (event_roster_id 연결, member_id 는 비어 있음)
 *  - 입장등록하면 그 좌석에 member_id 가 채워진다.
 *  - event_rosters.rotation_table_id 는 제거한다.
 *
 * 데이터 이전 (up)
 *  1) 회원 좌석 → 같은 행사·성별·번호표(members.name = event_rosters.ticket_no)의 명단과 연결.
 *  2) 입장등록 전(체크인 + 번호표 + 테이블 지정, 그 번호표의 회원 없음)인 명단 → 명단의 테이블로 좌석 생성.
 *     입장등록했지만 좌석이 없는 회원(자리에서 뺀 사람·이탈자)은 좌석을 새로 만들지 않는다. (좌석이 실제 자리 기준)
 *
 * 되돌리기 (down)
 *  - 명단 테이블 컬럼을 다시 만들고 좌석의 테이블로 채운 뒤, 회원 없는 좌석을 지우고 구조를 원래대로 돌린다.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rotation_seats', function (Blueprint $table) {
            $table->unsignedBigInteger('event_roster_id')->nullable()->after('event_id')
                ->comment('event_rosters.id (체크인 명단). 체크인하면 생기고, 입장등록 전에는 member_id 가 비어 있다');
            $table->unique('event_roster_id', 'rotation_seats_roster_unique');
            $table->foreign('event_roster_id', 'rotation_seats_roster_foreign')
                ->references('id')->on('event_rosters')->onUpdate('cascade')->onDelete('cascade');
        });

        Schema::table('rotation_seats', function (Blueprint $table) {
            $table->unsignedBigInteger('member_id')->nullable()->comment('members.id (입장등록한 회원). 입장등록 전이면 null')->change();
        });

        DB::transaction(function (): void {
            // 1) 회원 좌석 ↔ 명단 연결 (행사·성별·번호표)
            $rosterIdByKey = [];
            DB::table('event_rosters')->whereNotNull('ticket_no')
                ->orderBy('id')
                ->get(['id', 'event_id', 'gender', 'ticket_no'])
                ->each(function ($r) use (&$rosterIdByKey): void {
                    $rosterIdByKey[$r->event_id . '|' . $r->gender . '|' . (int) $r->ticket_no] = (int) $r->id;
                });

            $linkedRosterIds = [];
            DB::table('rotation_seats as s')
                ->join('members as m', 'm.id', '=', 's.member_id')
                ->orderBy('s.id')
                ->get(['s.id', 's.event_id', 'm.gender', 'm.name'])
                ->each(function ($row) use ($rosterIdByKey, &$linkedRosterIds): void {
                    if (! ctype_digit((string) $row->name)) {
                        return;
                    }
                    $rosterId = $rosterIdByKey[$row->event_id . '|' . $row->gender . '|' . (int) $row->name] ?? null;
                    if ($rosterId === null || isset($linkedRosterIds[$rosterId])) {
                        return;
                    }
                    DB::table('rotation_seats')->where('id', $row->id)->update(['event_roster_id' => $rosterId]);
                    $linkedRosterIds[$rosterId] = true;
                });

            // 2) 입장등록 전 명단 → 좌석 생성
            $memberKeys = [];
            DB::table('members')->get(['event_id', 'gender', 'name'])
                ->each(function ($m) use (&$memberKeys): void {
                    $memberKeys[$m->event_id . '|' . $m->gender . '|' . $m->name] = true;
                });

            $now = now();
            DB::table('event_rosters')
                ->whereNotNull('checked_in_at')
                ->whereNotNull('ticket_no')
                ->whereNotNull('rotation_table_id')
                ->whereIn('rotation_table_id', DB::table('rotation_tables')->select('id'))
                ->orderBy('id')
                ->get(['id', 'event_id', 'gender', 'ticket_no', 'rotation_table_id'])
                ->each(function ($r) use ($memberKeys, $linkedRosterIds, $now): void {
                    if (isset($linkedRosterIds[(int) $r->id]) || isset($memberKeys[$r->event_id . '|' . $r->gender . '|' . (int) $r->ticket_no])) {
                        return;
                    }
                    DB::table('rotation_seats')->insert([
                        'event_id'          => $r->event_id,
                        'event_roster_id'   => $r->id,
                        'member_id'         => null,
                        'rotation_table_id' => $r->rotation_table_id,
                        'created_at'        => $now,
                        'updated_at'        => $now,
                    ]);
                });
        });

        Schema::table('event_rosters', function (Blueprint $table) {
            $table->dropColumn('rotation_table_id');
        });
    }

    public function down(): void
    {
        Schema::table('event_rosters', function (Blueprint $table) {
            $table->unsignedBigInteger('rotation_table_id')->nullable()->after('ticket_no')
                ->comment('체크인 때 지정한 기준(홈) 테이블 (rotation_tables.id)');
        });

        DB::transaction(function (): void {
            DB::table('rotation_seats')->whereNotNull('event_roster_id')
                ->get(['event_roster_id', 'rotation_table_id'])
                ->each(function ($s): void {
                    DB::table('event_rosters')->where('id', $s->event_roster_id)->update(['rotation_table_id' => $s->rotation_table_id]);
                });

            // 회원 없는 좌석(입장등록 전)은 이전 구조에서 존재할 수 없다.
            DB::table('rotation_seats')->whereNull('member_id')->delete();
        });

        Schema::table('rotation_seats', function (Blueprint $table) {
            $table->dropForeign('rotation_seats_roster_foreign');
            $table->dropUnique('rotation_seats_roster_unique');
            $table->dropColumn('event_roster_id');
        });

        Schema::table('rotation_seats', function (Blueprint $table) {
            $table->unsignedBigInteger('member_id')->nullable(false)->comment('members.id (앉은 회원)')->change();
        });
    }
};
