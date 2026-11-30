<?php

namespace App\Services\Rotation;

use App\Exceptions\PaymentRuleException;
use App\Models\EventPayback;
use App\Models\EventRoster;
use App\Models\EventRound;
use App\Models\Member;
use App\Models\RotationSeat;
use App\Models\RotationTable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * 체크인 명단 도메인 서비스 — event_rosters.
 *
 * 관리자(호스트)가 행사별로 신청자를 닉네임·플랫폼·성별로 적어 두고, 현장에서 체크인하며 번호표를 부여한다.
 *
 * 번호표 규칙
 *  - 같은 행사·같은 성별 안에서만 유일하다. (남 3번 · 여 3번은 공존)
 *  - 1순위: 호스트가 직접 입력한 번호.  2순위: 비우면 그 성별의 가장 작은 빈 번호를 자동 배정.
 *  - 입장등록은 "체크인되어 번호표가 배정된" 번호로만 가능하고, 같은 번호로 두 번 가입할 수 없다.
 *  - 번호표를 바꾸면 이미 입장등록한 회원의 번호표(members.name)도 함께 바뀐다.
 */
class RosterService
{
    /** 번호표 최댓값 */
    public const TICKET_MAX = 999;

    /** 자동 배정 시 동시 체크인으로 번호가 겹칠 때 재시도 횟수 */
    private const AUTO_RETRY = 3;

    /**
     * 플랫폼 값 정규화. 허용값(문토/프립)이 아니면 기본값(문토)으로 귀속한다.
     */
    private function normalizePlatform(?string $platform): string
    {
        return in_array($platform, [Member::PLATFORM_MUNTO, Member::PLATFORM_FRIP], true)
            ? $platform
            : Member::PLATFORM_MUNTO;
    }

    /**
     * 성별 값 정규화. M/F 가 아니면 기본값 남(M)으로 귀속한다.
     */
    private function normalizeGender(?string $gender): string
    {
        return $gender === Member::GENDER_FEMALE ? Member::GENDER_FEMALE : Member::GENDER_MALE;
    }

    /**
     * 번호표 입력값을 정수로 정규화한다. 숫자가 아니거나 범위(1~TICKET_MAX) 밖이면 null.
     * ("03" → 3, 공백/비숫자 포함 시 null)
     */
    public function normalizeTicket(mixed $value): ?int
    {
        $value = trim((string) $value);
        if ($value === '' || ! ctype_digit($value)) {
            return null;
        }
        $n = (int) $value;

        return ($n >= 1 && $n <= self::TICKET_MAX) ? $n : null;
    }

    /**
     * 특정 행사의 체크인 명단. 성별(남→여) → 번호표 → 닉네임 순 정렬.
     *
     * @return Collection<int, EventRoster>
     */
    public function rosterList(int $eventId): Collection
    {
        return EventRoster::where('event_id', $eventId)
            ->orderByRaw("case when gender = 'M' then 0 when gender = 'F' then 1 else 2 end")
            ->orderByRaw('ticket_no is null')
            ->orderBy('ticket_no')
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }

    /**
     * 이 번호표가 이미 쓰이고 있는지. (체크인 명단 + 이미 입장등록한 회원 모두 확인)
     *
     * @param int|null $exceptRosterId 자기 자신 행은 제외
     */
    public function ticketTaken(int $eventId, string $gender, int $ticket, ?int $exceptRosterId = null): bool
    {
        $inRoster = EventRoster::where('event_id', $eventId)
            ->where('gender', $gender)
            ->where('ticket_no', $ticket)
            ->when($exceptRosterId !== null, fn ($q) => $q->where('id', '!=', $exceptRosterId))
            ->exists();
        if ($inRoster) {
            return true;
        }

        // 자기 행에 연결된 회원은 "남"이 아니므로, 제외 대상 행의 현재 번호와 같은 회원은 걸러낸다.
        $ownTicket = $exceptRosterId !== null
            ? EventRoster::where('id', $exceptRosterId)->value('ticket_no')
            : null;
        if ($ownTicket !== null && (int) $ownTicket === $ticket) {
            return false;
        }

        return $this->memberByTicket($eventId, $gender, $ticket) !== null;
    }

    /**
     * 번호표로 입장등록한 회원 조회. (회원의 번호표는 members.name 에 숫자 문자열로 저장된다.)
     */
    public function memberByTicket(int $eventId, string $gender, int $ticket): ?Member
    {
        return Member::where('event_id', $eventId)
            ->where('gender', $gender)
            ->where('name', (string) $ticket)
            ->first();
    }

    /**
     * 입장등록 시 회원에게 복사할 신청 플랫폼 — 연결 키(행사·성별·번호표)로 찾은 체크인 행의 값.
     * 행이 없으면 기본값(문토).
     */
    public function platformForTicket(int $eventId, string $gender, int $ticket): string
    {
        $platform = EventRoster::where('event_id', $eventId)
            ->where('gender', $gender)
            ->where('ticket_no', $ticket)
            ->value('platform');

        return $this->normalizePlatform($platform);
    }

    /**
     * 행사에서 입장등록한 번호표 현황. 키는 "성별|번호", 값은 입장등록 시각.
     * 체크인 목록에서 "이 번호표로 가입했는지"를 한 번의 조회로 표시하는 데 쓴다.
     *
     * @return array<string, string>
     */
    public function registeredTickets(int $eventId): array
    {
        $out = [];

        Member::where('event_id', $eventId)
            ->get(['gender', 'name', 'created_at'])
            ->each(function (Member $m) use (&$out): void {
                if (ctype_digit((string) $m->name)) {
                    $out[$m->gender . '|' . (int) $m->name] = $m->created_at?->format('Y-m-d H:i') ?? '';
                }
            });

        return $out;
    }

    /**
     * [2순위·자동] 그 성별에서 쓰이지 않은 가장 작은 번호.
     * 체크인 명단에 배정된 번호와 이미 입장등록한 회원의 번호를 모두 피한다. (빈 번호가 있으면 채운다)
     */
    public function nextTicketNo(int $eventId, string $gender): int
    {
        $used = EventRoster::where('event_id', $eventId)
            ->where('gender', $gender)
            ->whereNotNull('ticket_no')
            ->pluck('ticket_no')
            ->map(fn ($n) => (int) $n)
            ->all();

        $memberUsed = Member::where('event_id', $eventId)
            ->where('gender', $gender)
            ->pluck('name')
            ->filter(fn ($n) => ctype_digit((string) $n))
            ->map(fn ($n) => (int) $n)
            ->all();

        $taken = array_flip(array_merge($used, $memberUsed));

        $n = 1;
        while (isset($taken[$n])) {
            $n++;
        }

        return $n;
    }

    /**
     * 명단 1명 추가 (닉네임/플랫폼/성별). 번호표는 체크인할 때 부여한다.
     *
     * - 전화번호가 없으므로 중복 판정은 하지 않는다. (동명이인·동일 닉네임 허용)
     *
     * @param array{height?:mixed, birth_year?:mixed, job?:mixed, merit?:mixed} $profile 상세페이지 명단용 프로필(선택)
     * @param string|null $payType 결제 유형 (정가 N / 얼리버드 E / 무료 F, 비우면 정가)
     * @return array{isSuccess:bool, msg?:string}
     */
    public function rosterAdd(int $eventId, string $name, ?string $platform, ?string $gender, array $profile = [], ?string $payType = null): array
    {
        try {
            $roster = EventRoster::create([
                'event_id'   => $eventId,
                'name'       => trim($name),
                'gender'     => $this->normalizeGender($gender),
                'platform'   => $this->normalizePlatform($platform),
                'pay_type'   => array_key_exists((string) $payType, EventRoster::payTypeOptions()) ? $payType : EventRoster::PAY_NORMAL,
                'height'     => $this->normalizeHeight($profile['height'] ?? null),
                'birth_year' => $this->normalizeBirthYear($profile['birth_year'] ?? null),
                'job'        => $this->normalizeJob($profile['job'] ?? null),
                'merit'      => $this->normalizeMerit($profile['merit'] ?? null),
            ]);

            $res              = helpersSuccessMessage('명단에 추가했습니다.');
            $res['roster_id'] = $roster->id;

            return $res;
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /**
     * 키(cm) 정규화. 비었거나 숫자가 아니면 null.
     */
    private function normalizeHeight(mixed $value): ?int
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        return (int) $value;
    }

    /**
     * 출생연도 정규화. 2자리("97", "05")는 4자리로 환산한다.
     * (현재 연도의 뒤 2자리보다 크면 1900년대, 같거나 작으면 2000년대)
     */
    private function normalizeBirthYear(mixed $value): ?int
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        $year = (int) $value;
        if ($year < 100) {
            $year += $year > ((int) now()->format('y')) ? 1900 : 2000;
        }

        return $year;
    }

    /**
     * 직업 정규화. 비었으면 null.
     */
    private function normalizeJob(mixed $value): ?string
    {
        $job = trim((string) ($value ?? ''));

        return $job !== '' ? $job : null;
    }

    /**
     * 장점 정규화. 비었으면 null, 100자 초과는 잘라낸다.
     */
    private function normalizeMerit(mixed $value): ?string
    {
        $merit = trim((string) ($value ?? ''));

        return $merit !== '' ? mb_substr($merit, 0, 100) : null;
    }

    /**
     * 명단 1건 수정 (닉네임/플랫폼/성별).
     *
     * - 번호표가 배정된 뒤에는 성별을 바꿀 수 없다. (번호표는 성별 안에서만 유일하므로)
     *
     * @param array{name?:?string, platform?:?string, gender?:?string} $data
     */
    public function rosterUpdate(int $rosterId, array $data): array
    {
        try {
            $roster = EventRoster::findOrFail($rosterId);

            if (array_key_exists('gender', $data) && $data['gender'] !== null) {
                $gender = $this->normalizeGender($data['gender']);
                if ($gender !== $roster->gender && $roster->ticket_no !== null) {
                    return helpersFailMessage('번호표가 배정된 뒤에는 성별을 바꿀 수 없습니다. 체크인을 취소한 뒤 변경해 주세요.');
                }
                $roster->gender = $gender;
            }
            if (array_key_exists('name', $data)) {
                $roster->name = ($data['name'] !== null && $data['name'] !== '') ? trim($data['name']) : null;
            }
            if (array_key_exists('platform', $data) && $data['platform'] !== null) {
                $roster->platform = $this->normalizePlatform($data['platform']);
            }
            // 프로필(키·출생연도·직업): 키가 넘어오면 빈 값은 "지움"으로 처리한다.
            if (array_key_exists('height', $data)) {
                $roster->height = $this->normalizeHeight($data['height']);
            }
            if (array_key_exists('birth_year', $data)) {
                $roster->birth_year = $this->normalizeBirthYear($data['birth_year']);
            }
            if (array_key_exists('job', $data)) {
                $roster->job = $this->normalizeJob($data['job']);
            }
            if (array_key_exists('merit', $data)) {
                $roster->merit = $this->normalizeMerit($data['merit']);
            }
            $roster->save();

            // 이미 그 번호표로 입장등록한 회원이 있으면 플랫폼도 함께 맞춘다. (회원의 플랫폼은 체크인 값을 따른다.)
            if ($roster->ticket_no !== null) {
                $member = $this->memberByTicket((int) $roster->event_id, (string) $roster->gender, (int) $roster->ticket_no);
                if ($member !== null && $member->platform !== $roster->platform) {
                    $member->platform = $roster->platform;
                    $member->save();
                }
            }

            return helpersSuccessMessage('명단을 수정했습니다.');
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /**
     * 명단 삭제.
     *
     * - 체크인(참석)된 사람은 삭제할 수 없다. 먼저 체크인을 취소(미도착)해야 한다.
     *   (입장등록한 회원은 체크인 취소도 막혀 있으므로 자연히 삭제도 불가)
     *
     * @param array<int, int|string> $ids
     */
    public function rosterDelete(array $ids): array
    {
        try {
            // 페이백 대상은 삭제하면 페이백 기록(계좌·입금 처리)까지 함께 지워지므로 막는다.
            $rosters = EventRoster::withExists('payback')->whereIn('id', $ids)->get();
            if ($rosters->isEmpty()) {
                return helpersFailMessage('삭제할 명단을 찾을 수 없습니다.');
            }

            $blocked        = [];
            $paybackBlocked = [];
            $deletable      = [];
            foreach ($rosters as $roster) {
                // 체크인 이후(참석·입장등록)는 삭제 불가
                if ($roster->checked_in_at !== null) {
                    $blocked[] = $roster->name ?: ($roster->ticket_no . '번');
                } elseif ($roster->payback_exists) {
                    $paybackBlocked[] = $roster->name ?: '닉네임 없음';
                } else {
                    $deletable[] = $roster->id;
                }
            }

            if (! empty($deletable)) {
                EventRoster::whereIn('id', $deletable)->delete();
            }

            if (! empty($blocked) || ! empty($paybackBlocked)) {
                $list = function (array $names): string {
                    $more = count($names) > 5 ? ' 외 ' . (count($names) - 5) . '명' : '';

                    return implode(', ', array_slice($names, 0, 5)) . $more;
                };
                $msgs = [];
                if (! empty($blocked)) {
                    $msgs[] = '체크인한 참가자(' . $list($blocked) . ')는 삭제할 수 없습니다. 먼저 체크인을 취소해 주세요.';
                }
                if (! empty($paybackBlocked)) {
                    $msgs[] = '페이백 대상(' . $list($paybackBlocked) . ')은 삭제할 수 없습니다. 페이백 화면에서 먼저 빼 주세요.';
                }
                $msg = implode(' ', $msgs);
                if (! empty($deletable)) {
                    $msg .= ' 나머지 ' . count($deletable) . '건만 삭제했습니다.';
                }

                return helpersFailMessage($msg);
            }

            return helpersSuccessMessage('명단을 삭제했습니다.');
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /**
     * 체크인(참석) 토글.
     *
     * 미도착 → 참석:
     *   1순위) $manualTicket 이 있으면 그 번호를 부여한다. (이미 쓰이는 번호면 거부)
     *   2순위) 비어 있으면 그 성별의 가장 작은 빈 번호를 자동 배정한다.
     *   (이미 번호표가 있는 행은 그 번호를 유지한다.)
     * 참석 → 미도착: 번호표를 회수한다. 이미 그 번호로 입장등록한 회원이 있으면 취소할 수 없다.
     *
     * @return array{isSuccess:bool, msg?:string, checked_in?:bool, checked_in_at?:?string, ticket_no?:?int, assigned?:string}
     */
    public function rosterToggleCheckIn(int $rosterId, ?int $manualTicket = null, ?int $tableId = null): array
    {
        try {
            $roster = EventRoster::findOrFail($rosterId);

            // 참석 → 미도착 (취소)
            if ($roster->checked_in_at !== null) {
                if ($roster->ticket_no !== null
                    && $this->memberByTicket((int) $roster->event_id, (string) $roster->gender, (int) $roster->ticket_no) !== null) {
                    return helpersFailMessage('이미 입장등록한 번호표라 체크인을 취소할 수 없습니다.');
                }

                $roster->checked_in_at     = null;
                $roster->ticket_no         = null;
                $roster->rotation_table_id = null;  // 테이블 지정도 함께 회수
                $roster->left_member_id    = null;  // 이탈 기록도 함께 지운다.
                $roster->save();

                $res                  = helpersSuccessMessage('미도착으로 되돌렸습니다. 번호표를 회수했어요.');
                $res['checked_in']    = false;
                $res['checked_in_at'] = null;
                $res['ticket_no']     = null;

                return $res;
            }

            // 미도착 → 참석
            $eventId = (int) $roster->event_id;
            $gender  = (string) $roster->gender;

            // 테이블 지정(필수): 같은 행사의 테이블이어야 한다.
            if ($tableId !== null) {
                $tableError = $this->tableAssignError($roster, $tableId);
                if ($tableError !== null) {
                    return helpersFailMessage($tableError);
                }

                $roster->rotation_table_id = $tableId;
            }

            // 체크인하려면 테이블이 반드시 지정되어 있어야 한다. (이번에 지정했거나, 이전에 지정된 값이 있어야 함)
            if ($roster->rotation_table_id === null) {
                return helpersFailMessage('체크인하려면 앉을 테이블을 지정해 주세요.');
            }

            if ($manualTicket !== null) {
                // 1순위: 호스트가 직접 입력한 번호
                if ($manualTicket < 1 || $manualTicket > self::TICKET_MAX) {
                    return helpersFailMessage('번호표는 1~' . self::TICKET_MAX . ' 사이 숫자로 입력해 주세요.');
                }
                if ($this->ticketTaken($eventId, $gender, $manualTicket, $roster->id)) {
                    return helpersFailMessage("이미 사용 중인 번호표입니다. ({$manualTicket}번)");
                }
                $roster->ticket_no = $manualTicket;
                $assigned          = 'manual';
            } elseif ($roster->ticket_no !== null) {
                $assigned = 'existing';
            } else {
                // 2순위: 자동 배정 (동시 체크인으로 겹치면 다음 빈 번호로 재시도)
                $assigned = 'auto';
                for ($try = 1; ; $try++) {
                    try {
                        $roster->ticket_no     = $this->nextTicketNo($eventId, $gender);
                        $roster->checked_in_at = now();
                        $roster->save();
                        break;
                    } catch (UniqueConstraintViolationException $e) {
                        if ($try >= self::AUTO_RETRY) {
                            throw $e;
                        }
                    }
                }
            }

            if ($roster->checked_in_at === null) {
                $roster->checked_in_at = now();
                $roster->save();
            }

            $kindLabel                = ['manual' => '직접 입력', 'auto' => '자동 배정', 'existing' => '기존 번호 유지'][$assigned];
            $res                      = helpersSuccessMessage("참석 처리했습니다. 번호표 {$roster->ticket_no}번 ({$kindLabel})");
            $res['checked_in']        = true;
            $res['checked_in_at']     = $roster->checked_in_at?->format('Y-m-d H:i');
            $res['ticket_no']         = (int) $roster->ticket_no;
            $res['rotation_table_id'] = $roster->rotation_table_id !== null ? (int) $roster->rotation_table_id : null;
            $res['assigned']          = $assigned;

            return $res;
        } catch (UniqueConstraintViolationException) {
            return helpersFailMessage('번호표가 겹쳤습니다. 다시 시도해 주세요.');
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /**
     * 이 명단 행을 해당 테이블에 앉힐 수 없는 이유를 돌려준다. (가능하면 null)
     *
     *  - 같은 행사의 테이블이어야 한다.
     *  - 1:1 소개팅은 테이블당 같은 성별 1명 원칙 → 같은 성별이 이미 앉은 테이블은 거부.
     */
    private function tableAssignError(EventRoster $roster, int $tableId): ?string
    {
        $eventId = (int) $roster->event_id;

        $validTable = RotationTable::where('event_id', $eventId)->where('id', $tableId)->exists();
        if (! $validTable) {
            return '선택한 테이블이 이 행사에 없습니다.';
        }

        $event = EventRound::find($eventId);
        if ($event !== null && $event->isOneToOne()) {
            $sameGenderTaken = EventRoster::where('event_id', $eventId)
                ->where('gender', (string) $roster->gender)
                ->where('rotation_table_id', $tableId)
                ->where('id', '!=', $roster->id)
                ->whereNotNull('checked_in_at')
                ->exists();
            if ($sameGenderTaken) {
                return '1:1 소개팅은 테이블당 같은 성별 한 명만 앉을 수 있어요. 다른 테이블을 선택해 주세요.';
            }
        }

        return null;
    }

    /**
     * 관리자가 번호표를 변경한다. (체크인되어 번호표가 있는 행만)
     *
     * - 이미 그 번호표로 입장등록한 회원이 있으면 회원의 번호표(members.name)도 함께 바꿔 연결을 유지한다.
     * - 바꾸려는 번호를 다른 사람이 쓰고 있으면 거부한다. (먼저 그 사람의 번호를 바꿔야 한다.)
     * - $tableId 를 주면 앉을 테이블도 함께 바꾼다. (체크인과 같은 검증)
     *
     * @return array{isSuccess:bool, msg?:string, ticket_no?:int, rotation_table_id?:?int}
     */
    public function rosterSetTicket(int $rosterId, int $newTicket, ?int $tableId = null): array
    {
        try {
            if ($newTicket < 1 || $newTicket > self::TICKET_MAX) {
                return helpersFailMessage('번호표는 1~' . self::TICKET_MAX . ' 사이 숫자로 입력해 주세요.');
            }

            return DB::transaction(function () use ($rosterId, $newTicket, $tableId): array {
                $roster = EventRoster::lockForUpdate()->findOrFail($rosterId);

                if ($roster->checked_in_at === null || $roster->ticket_no === null) {
                    return helpersFailMessage('체크인(참석) 처리된 사람만 번호표를 바꿀 수 있습니다.');
                }

                $eventId = (int) $roster->event_id;
                $gender  = (string) $roster->gender;
                $old     = (int) $roster->ticket_no;

                $oldTableId   = $roster->rotation_table_id !== null ? (int) $roster->rotation_table_id : null;
                $tableChanged = $tableId !== null && $tableId !== $oldTableId;

                if ($tableChanged) {
                    $tableError = $this->tableAssignError($roster, $tableId);
                    if ($tableError !== null) {
                        return helpersFailMessage($tableError);
                    }
                }

                if ($old === $newTicket) {
                    if (! $tableChanged) {
                        $res                      = helpersSuccessMessage('변경된 내용이 없습니다.');
                        $res['ticket_no']         = $old;
                        $res['rotation_table_id'] = $oldTableId;

                        return $res;
                    }

                    // 번호는 그대로, 테이블만 변경
                    $roster->rotation_table_id = $tableId;
                    $roster->save();

                    $newTableNo               = RotationTable::whereKey($tableId)->value('table_no');
                    $res                      = helpersSuccessMessage("앉을 테이블을 {$newTableNo}번으로 바꿨습니다.");
                    $res['ticket_no']         = $old;
                    $res['rotation_table_id'] = $tableId;

                    return $res;
                }

                if ($this->ticketTaken($eventId, $gender, $newTicket, $roster->id)) {
                    return helpersFailMessage("{$newTicket}번은 이미 사용 중입니다. 먼저 그 번호를 쓰는 사람의 번호표를 바꿔 주세요.");
                }

                $member = $this->memberByTicket($eventId, $gender, $old);

                $roster->ticket_no = $newTicket;
                if ($tableChanged) {
                    $roster->rotation_table_id = $tableId;
                }
                $roster->save();

                if ($member !== null) {
                    $member->name = (string) $newTicket;
                    $member->save();
                }

                $res                      = helpersSuccessMessage("번호표를 {$old}번 → {$newTicket}번으로 바꿨습니다."
                    . ($tableChanged ? ' (테이블도 변경)' : '')
                    . ($member ? ' (입장등록한 회원 번호도 함께 변경)' : ''));
                $res['ticket_no']         = $newTicket;
                $res['rotation_table_id'] = $roster->rotation_table_id !== null ? (int) $roster->rotation_table_id : null;

                return $res;
            });
        } catch (UniqueConstraintViolationException) {
            return helpersFailMessage('번호표가 겹쳤습니다. 다시 시도해 주세요.');
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /**
     * 참석한 참가자의 이탈(환불) 처리.
     *
     * 한 트랜잭션에서 아래를 모두 처리하고, 하나라도 실패하면 전부 되돌린다.
     *  1) 환불 비율(80/100)을 정하면 페이백으로 기록하고 곧바로 입금 완료 처리한다. (매출에는 기존 계산식 그대로 반영)
     *  2) 입장등록한 회원이면 기준(홈) 좌석을 지운다. 회원·메시지·투표 기록은 그대로 남긴다.
     *  3) 번호표를 재사용할 수 있게 푼다. 남아 있는 회원의 번호표(members.name)는 "이탈{전화번호 뒤 4자리}" 로 바꾼다. (같은 이름이 있으면 뒤에 회원 id 를 붙인다)
     *  4) 명단의 번호표·테이블 지정을 비운다. checked_in_at 은 남긴다. (참석 기록 + 노쇼 집계에서 제외)
     *
     * 이탈 상태는 따로 저장하지 않고 "체크인됨 + 번호표 없음" 으로 판단한다.
     *
     * @param int|null $refundRate 80 | 100. null 이면 환불 없이 이탈만 처리한다.
     * @return array{isSuccess:bool, msg?:string}
     */
    public function rosterLeave(int $eventId, int $rosterId, ?int $refundRate, ?int $adminId): array
    {
        try {
            $event = EventRound::findOrFail($eventId);
            if ($event->status === EventRound::STATUS_CLOSED) {
                return helpersFailMessage('종료된 행사는 이탈 처리할 수 없습니다.');
            }

            return DB::transaction(function () use ($eventId, $rosterId, $refundRate, $adminId): array {
                $roster = EventRoster::where('event_id', $eventId)->lockForUpdate()->find($rosterId);
                if ($roster === null) {
                    throw new PaymentRuleException('이 행사의 명단에서 찾을 수 없습니다.');
                }
                if ($roster->checked_in_at === null || $roster->ticket_no === null) {
                    throw new PaymentRuleException('체크인(번호표 배정)된 참가자만 이탈 처리할 수 있습니다.');
                }

                $refundText = '환불 없이';
                $snapshot   = [
                    'ticket_no'         => (int) $roster->ticket_no,
                    'table_id'          => $roster->rotation_table_id !== null ? (int) $roster->rotation_table_id : null,
                    'refund_rate'       => null,
                    'prev_payback_rate' => null,
                ];
                if ($refundRate !== null) {
                    $paybackService = app(PaybackService::class);
                    $payback        = EventPayback::where('event_roster_id', $roster->id)->lockForUpdate()->first();

                    if ($payback !== null && $payback->isTransferred()) {
                        if ((int) $payback->payback_rate !== $refundRate) {
                            throw new PaymentRuleException("이미 {$payback->payback_rate}% 환불(입금 완료)된 사람입니다. 다른 비율로 바꿀 수 없습니다.");
                        }
                    } else {
                        $snapshot['refund_rate']       = $refundRate;
                        $snapshot['prev_payback_rate'] = $payback?->payback_rate;

                        $res = $paybackService->applyRosterPayment($eventId, $roster->id, ['payback_rate' => $refundRate]);
                        if (($res['isSuccess'] ?? false) !== true) {
                            throw new PaymentRuleException($res['msg'] ?? '환불을 기록하지 못했습니다.');
                        }

                        $payback = EventPayback::where('event_roster_id', $roster->id)->firstOrFail();
                        $res     = $paybackService->setTransferred($eventId, $payback->id, true, $adminId);
                        if (($res['isSuccess'] ?? false) !== true) {
                            throw new PaymentRuleException($res['msg'] ?? '환불 입금 완료 처리에 실패했습니다.');
                        }
                    }

                    $refundText = "{$refundRate}%(" . number_format((int) $payback->payback_amount) . '원) 환불하고';
                }

                $ticket = (int) $roster->ticket_no;
                $member = $this->memberByTicket($eventId, (string) $roster->gender, $ticket);
                if ($member !== null) {
                    RotationSeat::where('event_id', $eventId)->where('member_id', $member->id)->delete();
                    $member->name = $this->leftMemberName($member);
                    $member->save();
                }

                $roster->ticket_no         = null;
                $roster->rotation_table_id = null;
                $roster->left_member_id    = $member?->id;
                $roster->left_snapshot     = $snapshot;
                $roster->save();

                return helpersSuccessMessage("{$refundText} 이탈 처리했습니다. {$ticket}번 번호표는 다시 쓸 수 있어요.");
            });
        } catch (PaymentRuleException $e) {
            return helpersFailMessage($e->getMessage());
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /**
     * 이탈한 회원의 새 이름: "이탈" + 전화번호 뒤 4자리. (같은 행사·성별에 같은 이름이 있으면 "-회원id" 를 붙여 유일하게 한다.)
     * 전화번호가 없거나 숫자가 4자리 미만이면 회원 id 를 쓴다.
     */
    private function leftMemberName(Member $member): string
    {
        $digits = preg_replace('/\D/', '', (string) $member->phone) ?? '';
        $name   = '이탈' . (strlen($digits) >= 4 ? substr($digits, -4) : $member->id);

        $taken = Member::withTrashed()
            ->where('event_id', $member->event_id)
            ->where('gender', $member->gender)
            ->where('name', $name)
            ->where('id', '!=', $member->id)
            ->exists();

        return $taken ? $name . '-' . $member->id : $name;
    }

    /**
     * 이탈(환불) 처리 원복.
     *
     * 한 트랜잭션에서 이탈 처리 직전 상태로 되돌린다. 하나라도 실패하면 전부 되돌아간다.
     *  1) 이탈 처리로 만든 환불 입금 완료를 취소한다. 처리 전에 페이백이 없었으면 페이백을 지우고, 있었으면 그 비율로 돌린다.
     *  2) 번호표를 복구한다. 그 사이 다른 사람이 썼으면 가장 작은 빈 번호를 새로 배정한다.
     *  3) 기준(홈) 테이블을 복구한다. 테이블이 없어졌거나 1:1에서 자리가 찼으면 비워 두므로 직접 지정해야 한다.
     *  4) 입장등록한 회원이었으면 회원 번호표와 홈 좌석(테이블이 있을 때)도 되살린다.
     *
     * @return array{isSuccess:bool, msg?:string}
     */
    public function rosterRestore(int $eventId, int $rosterId): array
    {
        try {
            $event = EventRound::findOrFail($eventId);
            if ($event->status === EventRound::STATUS_CLOSED) {
                return helpersFailMessage('종료된 행사는 이탈 원복을 할 수 없습니다.');
            }

            return DB::transaction(function () use ($eventId, $rosterId): array {
                $roster = EventRoster::where('event_id', $eventId)->lockForUpdate()->find($rosterId);
                if ($roster === null) {
                    throw new PaymentRuleException('이 행사의 명단에서 찾을 수 없습니다.');
                }
                $snapshot = $roster->left_snapshot;
                if ($roster->checked_in_at === null || $roster->ticket_no !== null || ! is_array($snapshot)) {
                    throw new PaymentRuleException('이탈 처리 기록이 없어 원복할 수 없습니다.');
                }

                $notes = [];

                // 1) 환불 취소
                if (($snapshot['refund_rate'] ?? null) !== null) {
                    $paybackService = app(PaybackService::class);
                    $payback        = EventPayback::where('event_roster_id', $roster->id)->lockForUpdate()->first();
                    if ($payback !== null) {
                        $res = $paybackService->setTransferred($eventId, $payback->id, false, null);
                        if (($res['isSuccess'] ?? false) !== true) {
                            throw new PaymentRuleException($res['msg'] ?? '환불 입금 완료를 취소하지 못했습니다.');
                        }

                        $prevRate = $snapshot['prev_payback_rate'] ?? null;
                        $res      = $prevRate === null
                            ? $paybackService->delete($eventId, $payback->id)
                            : $paybackService->applyRosterPayment($eventId, $roster->id, ['payback_rate' => (int) $prevRate]);
                        if (($res['isSuccess'] ?? false) !== true) {
                            throw new PaymentRuleException($res['msg'] ?? '환불 기록을 되돌리지 못했습니다.');
                        }
                    }
                    $notes[] = '환불 취소';
                }

                // 2) 번호표 복구 (그 사이 다른 사람이 썼으면 새 번호)
                $gender = (string) $roster->gender;
                $ticket = (int) ($snapshot['ticket_no'] ?? 0);
                if ($ticket < 1 || $this->ticketTaken($eventId, $gender, $ticket, $roster->id)) {
                    $ticket  = $this->nextTicketNo($eventId, $gender);
                    $notes[] = "원래 번호표는 이미 쓰여 {$ticket}번으로 새로 배정";
                } else {
                    $notes[] = "번호표 {$ticket}번 복구";
                }

                // 3) 테이블 복구
                $tableId = $snapshot['table_id'] ?? null;
                if ($tableId !== null) {
                    $tableError = $this->tableAssignError($roster, (int) $tableId);
                    if ($tableError !== null) {
                        $tableId = null;
                    }
                }
                $notes[] = $tableId !== null ? '테이블 복구' : '테이블은 비어 있어 직접 지정 필요';

                // 4) 회원·좌석 복구
                if ($roster->left_member_id !== null) {
                    $member = Member::where('event_id', $eventId)->find($roster->left_member_id);
                    if ($member !== null) {
                        $member->name = (string) $ticket;
                        $member->save();
                        if ($tableId !== null) {
                            RotationSeat::updateOrCreate(
                                ['event_id' => $eventId, 'member_id' => $member->id],
                                ['rotation_table_id' => (int) $tableId],
                            );
                        }
                    }
                }

                $roster->ticket_no         = $ticket;
                $roster->rotation_table_id = $tableId !== null ? (int) $tableId : null;
                $roster->left_member_id    = null;
                $roster->left_snapshot     = null;
                $roster->save();

                return helpersSuccessMessage('이탈 처리를 원복했습니다. (' . implode(' · ', $notes) . ')');
            });
        } catch (PaymentRuleException $e) {
            return helpersFailMessage($e->getMessage());
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /**
     * 입장등록 가능한 번호표인지 판정한다.
     *
     * 통과 조건: 체크인되어 이 번호표가 배정된 행이 있고(같은 행사·같은 성별), 아직 그 번호로 가입한 회원이 없을 것.
     *
     * @return array{ok:bool, message?:string, ticket?:int}
     */
    public function checkRegistrableTicket(int $eventId, string $gender, mixed $rawTicket): array
    {
        $ticket = $this->normalizeTicket($rawTicket);
        if ($ticket === null) {
            return ['ok' => false, 'message' => '번호표는 숫자로 입력해주세요.'];
        }

        $assigned = EventRoster::where('event_id', $eventId)
            ->where('gender', $gender)
            ->where('ticket_no', $ticket)
            ->whereNotNull('checked_in_at')
            ->exists();
        if (! $assigned) {
            return ['ok' => false, 'message' => '체크인 명단에 없는 번호표입니다. 호스트에게 번호표를 받은 뒤 입력해주세요.'];
        }

        if ($this->memberByTicket($eventId, $gender, $ticket) !== null) {
            return ['ok' => false, 'message' => '이미 입장등록된 번호표입니다. 번호표를 다시 확인해주세요.'];
        }

        return ['ok' => true, 'ticket' => $ticket];
    }

    /**
     * 체크인 명단(roster) 기준 테이블별 성비.
     *  - 체크인되어 테이블이 지정된 행만 집계한다. (입장등록 전에도 즉시 반영)
     *  - 모든 테이블을 0부터 포함해 반환한다.
     *
     * @return array<int, array{table_no:int, male:int, female:int, total:int}>
     */
    public function tableGenderRatios(int $eventId): array
    {
        $tables = RotationTable::where('event_id', $eventId)
            ->orderBy('table_no')
            ->get(['id', 'table_no']);

        // 체크인 + 테이블 지정된 roster 를 테이블별 성별로 집계.
        $rosters = EventRoster::where('event_id', $eventId)
            ->whereNotNull('checked_in_at')
            ->whereNotNull('rotation_table_id')
            ->get(['gender', 'rotation_table_id']);

        $byTableId = [];
        foreach ($rosters as $r) {
            $tid = (int) $r->rotation_table_id;
            if (! isset($byTableId[$tid])) { $byTableId[$tid] = ['M' => 0, 'F' => 0]; }
            if ($r->gender === Member::GENDER_FEMALE) { $byTableId[$tid]['F']++; }
            else { $byTableId[$tid]['M']++; }
        }

        return $tables->map(function (RotationTable $t) use ($byTableId) {
            $c = $byTableId[$t->id] ?? ['M' => 0, 'F' => 0];
            return [
                'table_no' => (int) $t->table_no,
                'male'     => $c['M'],
                'female'   => $c['F'],
                'total'    => $c['M'] + $c['F'],
            ];
        })->toArray();
    }

    /**
     * 관리자가 입장 회원의 키·출생연도·직업을 고쳤을 때, 연결된 체크인 명단 행에도 같은 값을 반영한다.
     *
     * 입장등록은 이 값을 체크인 명단에서 복사해 오고, 상세페이지/명단 이미지는 체크인 명단을 읽으므로
     * 한쪽만 고치면 두 화면의 값이 어긋난다. 연결 키는 (행사, 성별, 번호표)이며 값이 있는 항목만 덮어쓴다.
     *
     * @param array{height?:?int, birth_year?:?int, job?:?string} $profile
     */
    public function syncProfileFromMember(int $eventId, string $gender, int $ticket, array $profile): void
    {
        $roster = EventRoster::where('event_id', $eventId)
            ->where('gender', $gender)
            ->where('ticket_no', $ticket)
            ->first();
        if ($roster === null) {
            return;
        }

        foreach (['height', 'birth_year', 'job'] as $key) {
            if (($profile[$key] ?? null) !== null && $profile[$key] !== '') {
                $roster->{$key} = $profile[$key];
            }
        }

        if ($roster->isDirty()) {
            $roster->save();
        }
    }

    /**
     * 입장등록 시 체크인 명단에서 끌어다 쓸 프로필(출생연도·키·직업).
     * 연결 키(행사·성별·번호표)로 체크인된 행을 찾아, 값이 있는 항목만 돌려준다.
     *
     * @return array{birth_year?:int, height?:int, job?:string}
     */
    public function profileForTicket(int $eventId, string $gender, int $ticket): array
    {
        $roster = EventRoster::where('event_id', $eventId)
            ->where('gender', $gender)
            ->where('ticket_no', $ticket)
            ->whereNotNull('checked_in_at')
            ->first(['birth_year', 'height', 'job']);

        if ($roster === null) {
            return [];
        }

        return array_filter([
            'birth_year' => $roster->birth_year,
            'height'     => $roster->height,
            'job'        => $roster->job,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /**
     * 번호표(같은 행사·같은 성별)로 체크인 때 지정된 테이블 id 를 찾는다.
     *  - 참가자 입장등록 시, 참가자가 고르지 않고 이 값으로 좌석을 자동 생성한다.
     *
     * @return int|null  지정된 테이블 id. 없으면 null.
     */
    public function tableForTicket(int $eventId, string $gender, int $ticket): ?int
    {
        $roster = EventRoster::where('event_id', $eventId)
            ->where('gender', $gender)
            ->where('ticket_no', $ticket)
            ->whereNotNull('checked_in_at')
            ->first(['rotation_table_id']);

        return $roster?->rotation_table_id !== null ? (int) $roster->rotation_table_id : null;
    }

    /**
     * [마이그레이션용] 기존 좌석(rotation_seats)의 테이블을 체크인 명단(event_rosters)에 역동기화한다.
     *
     * 옵션A 이전에 입장등록한 회원들은 event_rosters.rotation_table_id 가 비어 있다.
     * 이미 만들어진 rotation_seats(= 실제 좌석)의 테이블을 읽어, 같은 번호표·성별의 roster 행에 채운다.
     *  - 연결 키: member(gender, name=번호표) ↔ roster(gender, ticket_no)
     *  - 이미 roster 에 테이블이 있으면 덮어쓰지 않는다. (수동 지정 보존)
     *
     * @return array{isSuccess:bool, msg?:string, updated?:int, skipped?:int}
     */
    public function syncTablesFromSeats(int $eventId): array
    {
        try {
            // 이 행사의 좌석(회원 성별 + 번호표 + 좌석 테이블번호) 로드.
            $seats = \App\Models\RotationSeat::with(['member:id,gender,name', 'table:id,table_no'])
                ->where('event_id', $eventId)
                ->get();

            if ($seats->isEmpty()) {
                return helpersFailMessage('동기화할 좌석(입장등록)이 없습니다.');
            }

            $updated = 0;
            $skipped = 0;

            DB::transaction(function () use ($eventId, $seats, &$updated, &$skipped): void {
                foreach ($seats as $seat) {
                    $gender   = $seat->member?->gender;
                    $ticketNo = $seat->member?->name; // 번호표는 members.name 에 숫자 문자열로 저장
                    $tableId  = $seat->rotation_table_id;

                    if ($gender === null || $ticketNo === null || $tableId === null || ! ctype_digit((string) $ticketNo)) {
                        $skipped++;
                        continue;
                    }

                    // 같은 행사·성별·번호표의 roster 를 찾아, 테이블이 비어 있으면 채운다.
                    $roster = EventRoster::where('event_id', $eventId)
                        ->where('gender', $gender)
                        ->where('ticket_no', (int) $ticketNo)
                        ->first();

                    if ($roster === null || $roster->rotation_table_id !== null) {
                        $skipped++;
                        continue;
                    }

                    $roster->rotation_table_id = (int) $tableId;
                    $roster->save();
                    $updated++;
                }
            });

            $res            = helpersSuccessMessage("좌석 기준으로 명단 테이블을 동기화했습니다. 반영 {$updated}건, 건너뜀 {$skipped}건");
            $res['updated'] = $updated;
            $res['skipped'] = $skipped;

            return $res;
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /**
     * [개발용] 현재 체크인(참석)된 사람들 기준으로 입장등록(회원)을 더미 데이터로 생성한다.
     *
     * 실제 입장등록 흐름과 동일하게:
     *  - 체크인되어 번호표가 배정된 행 중, 아직 그 번호표로 가입한 회원이 없는 사람만 대상으로 한다.
     *  - 회원(members)을 더미 프로필(팩토리)로 생성하되 번호표(members.name)·성별·플랫폼은 체크인 값을 따른다.
     *  - 로테이션 기준(홈) 좌석(rotation_seats)을 테이블에 배치한다.
     *    (1:1 행사는 테이블당 같은 성별 1명 제약을 지키고, 그 외는 성별별 라운드로빈)
     *
     * 운영 데이터가 아닌 테스트 편의용이므로 비밀번호는 고정값('q')으로 둔다.
     *
     * 건너뛴 사유를 나눠 돌려준다. (원스텝 등에서 "왜 입장등록이 안 됐는지" 알리기 위함)
     *  - already: 이미 그 번호표로 입장등록한 회원이 있음 (정상)
     *  - no_seat: 1:1 인데 그 성별을 앉힐 테이블이 없음
     *  - not_checked_in: 아직 체크인(번호표 배정)이 안 된 명단 — 입장등록 대상이 아님
     *
     * @return array{isSuccess:bool, msg?:string, created?:int, skipped?:int, already?:int, no_seat?:int, no_seat_names?:list<string>, not_checked_in?:int}
     */
    public function devSeedRegistrations(int $eventId): array
    {
        try {
            $event = \App\Models\EventRound::find($eventId);
            if ($event === null) {
                return helpersFailMessage('행사를 찾을 수 없습니다.');
            }

            $tables = \App\Models\RotationTable::where('event_id', $eventId)
                ->orderBy('table_no')
                ->get();
            if ($tables->isEmpty()) {
                return helpersFailMessage('테이블이 없어 좌석을 배치할 수 없습니다. 먼저 테이블을 생성해 주세요.');
            }

            $isOne = $event->isOneToOne();

            // 체크인되어 번호표가 있는 사람만 (성별 → 번호표 순)
            $rosters = EventRoster::where('event_id', $eventId)
                ->whereNotNull('checked_in_at')
                ->whereNotNull('ticket_no')
                ->orderBy('gender')
                ->orderBy('ticket_no')
                ->get();

            // 체크인(번호표 배정)이 안 되어 입장등록할 수 없는 명단 수
            $notCheckedIn = EventRoster::where('event_id', $eventId)
                ->where(fn ($q) => $q->whereNull('checked_in_at')->orWhereNull('ticket_no'))
                ->count();

            return DB::transaction(function () use ($event, $eventId, $rosters, $tables, $isOne, $notCheckedIn): array {
                // 이미 어떤 성별이 앉은 테이블 집합 (1:1 제약 판정용). [table_id => ['M'=>bool,'F'=>bool]]
                $occupied = [];
                \App\Models\RotationSeat::with('member:id,gender')
                    ->where('event_id', $eventId)
                    ->get()
                    ->each(function ($seat) use (&$occupied): void {
                        $g = $seat->member?->gender;
                        $occupied[$seat->rotation_table_id][$g] = true;
                    });

                // 성별별 라운드로빈 커서 (와인파티 균등 배치용)
                $cursor = ['M' => 0, 'F' => 0];

                // 더미 전화번호 충돌 방지: 이 행사에 이미 쓰인 번호 뒤에서부터 채운다.
                $usedPhones = \App\Models\Member::where('event_id', $eventId)->pluck('phone')->flip();

                $created     = 0;
                $already     = 0;
                $noSeat      = 0;
                $noSeatNames = [];
                // 트랜잭션 커밋 후 브로드캐스트할 음료 선택 회원 (롤백 시 잘못된 신호 방지)
                $drinkChosen = [];
                // 1:1 더미 음료 선택용 — 이 행사에 등록된 음료 id 목록 (음료 선택이 꺼져 있으면 고르지 않음)
                $drinkIds = $event->usesDrinks() ? $event->drinks()->pluck('id')->map(fn ($id) => (int) $id)->all() : [];

                foreach ($rosters as $roster) {
                    $gender = (string) $roster->gender;
                    $ticket = (int) $roster->ticket_no;

                    // 이미 그 번호표로 가입한 회원이 있으면 건너뛴다.
                    if ($this->memberByTicket($eventId, $gender, $ticket) !== null) {
                        $already++;

                        continue;
                    }

                    // 배치할 테이블 선택:
                    //  1순위) 체크인 때 관리자가 지정한 테이블(roster.rotation_table_id) — 실제 입장등록과 동일.
                    //  2순위) 과거 데이터 등으로 지정이 없으면 라운드로빈/1:1 규칙으로 폴백.
                    $table = null;
                    if ($roster->rotation_table_id !== null) {
                        $table = $tables->firstWhere('id', (int) $roster->rotation_table_id);
                    }
                    if ($table === null) {
                        $table = $this->pickTableForSeed($tables, $gender, $isOne, $occupied, $cursor);
                    }
                    if ($table === null) {
                        // 1:1 인데 그 성별을 더 앉힐 자리가 없으면 건너뛴다.
                        $noSeat++;
                        $noSeatNames[] = (string) $roster->name;

                        continue;
                    }

                    // 유일한 더미 전화번호 생성 (이 행사 내 unique 제약 충족)
                    $phone = $this->nextDummyPhone($usedPhones);

                    $factory = \App\Models\Member::factory()->for($event, 'eventRound');
                    $factory = $gender === Member::GENDER_FEMALE ? $factory->female() : $factory->male();

                    $member = $factory->create([
                        'name'           => (string) $ticket,
                        'phone'          => $phone,
                        'password'       => 'q',
                        'platform'       => $this->normalizePlatform($roster->platform),
                        // 1:1 소개팅은 입장등록에서 음료를 고르므로 더미도 등록된 음료 중 하나를 무작위로 고른다.
                        'event_drink_id' => $isOne && $drinkIds !== [] ? $drinkIds[array_rand($drinkIds)] : null,
                    ]);

                    \App\Models\RotationSeat::create([
                        'event_id'          => $eventId,
                        'member_id'         => $member->id,
                        'rotation_table_id' => $table->id,
                    ]);

                    // 실제 입장등록과 동일하게, 음료를 골랐다면 관리자 로테이션 진행 화면에 실시간으로 알린다.
                    if ($member->event_drink_id !== null) {
                        $drinkChosen[] = $member;
                    }

                    $occupied[$table->id][$gender] = true;
                    $created++;
                }

                $msg = "입장등록 더미 {$created}건 생성"
                    . ($already > 0 ? ", 이미 등록 {$already}건" : '')
                    . ($noSeat > 0 ? ", 자리가 없어 {$noSeat}명 건너뜀" : '')
                    . ($notCheckedIn > 0 ? ", 체크인 안 된 명단 {$notCheckedIn}명은 제외" : '');

                $res                   = helpersSuccessMessage($msg);
                $res['created']        = $created;
                $res['skipped']        = $already + $noSeat;
                $res['already']        = $already;
                $res['no_seat']        = $noSeat;
                $res['no_seat_names']  = $noSeatNames;
                $res['not_checked_in'] = $notCheckedIn;

                // 커밋이 끝난 뒤에 신호를 보낸다. (롤백되면 보내지 않음)
                DB::afterCommit(function () use ($drinkChosen): void {
                    foreach ($drinkChosen as $member) {
                        broadcast(new \App\Events\MemberDrinkChosen($member));
                    }
                });

                return $res;
            });
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /** [개발용] 더미 명단 한 번에 추가할 수 있는 성별당 최대 인원 */
    public const DEV_ROSTER_MAX = 100;

    /**
     * [개발용] 체크인 명단에 더미 신청자를 추가한다. (닉네임: 더미남N / 더미여N, 플랫폼 무작위)
     *
     * 닉네임 번호는 이 행사에 이미 있는 더미 닉네임 뒤에서 이어 붙인다.
     *
     * @return array{isSuccess:bool, msg?:string, created?:int}
     */
    public function devSeedRosters(int $eventId, int $maleCount, int $femaleCount): array
    {
        try {
            $maleCount   = max(0, min(self::DEV_ROSTER_MAX, $maleCount));
            $femaleCount = max(0, min(self::DEV_ROSTER_MAX, $femaleCount));
            if ($maleCount + $femaleCount === 0) {
                return helpersFailMessage('추가할 인원을 1명 이상 입력해 주세요.');
            }

            $platforms = [Member::PLATFORM_MUNTO, Member::PLATFORM_FRIP];

            return DB::transaction(function () use ($eventId, $maleCount, $femaleCount, $platforms): array {
                $created = 0;
                foreach ([Member::GENDER_MALE => $maleCount, Member::GENDER_FEMALE => $femaleCount] as $gender => $count) {
                    $prefix = $gender === Member::GENDER_FEMALE ? '더미여' : '더미남';
                    $start  = EventRoster::where('event_id', $eventId)
                        ->where('name', 'like', $prefix . '%')
                        ->count();

                    for ($i = 1; $i <= $count; $i++) {
                        EventRoster::create([
                            'event_id' => $eventId,
                            'name'     => $prefix . ($start + $i),
                            'gender'   => $gender,
                            'platform' => $platforms[array_rand($platforms)],
                            ...$this->dummyProfile($gender),
                        ]);
                        $created++;
                    }
                }

                $res            = helpersSuccessMessage("더미 명단 {$created}명을 추가했습니다.");
                $res['created'] = $created;

                return $res;
            });
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /**
     * [개발용] 더미 명단용 프로필(키·출생연도·직업) — 성별에 맞는 현실적인 범위에서 무작위로 만든다.
     *
     * @return array{height:int, birth_year:int, job:string, merit:string}
     */
    private function dummyProfile(string $gender): array
    {
        $jobs = ['개발자', '디자이너', '간호사', '교사', '마케터', '회계사', '공무원', '의사', '연구원', '프리랜서', '대기업 사무직', '금융권', 'PD', '약사', '변호사'];
        $merits = ['잘 웃어요', '배려심이 깊어요', '성실해요', '유머감각이 있어요', '긍정적이에요', '경청을 잘해요'];
        $year = (int) now()->year;

        return [
            'height'     => $gender === Member::GENDER_FEMALE ? random_int(155, 172) : random_int(170, 188),
            // 만 24~39세 범위(출생연도)
            'birth_year' => $year - random_int(24, 39),
            'job'        => $jobs[array_rand($jobs)],
            'merit'      => $merits[array_rand($merits)],
        ];
    }

    /**
     * [개발용] 아직 미도착인 명단을 전부 체크인한다. (번호표 자동 배정 + 테이블 자동 지정)
     *
     * 테이블 지정 규칙은 체크인 모달의 기본 선택과 같다.
     *  - 1:1(one): 그 성별이 아직 없는 테이블 중 번호가 가장 작은 곳. 자리가 없으면 건너뛴다.
     *  - 그 외(와인파티): 그 성별 인원이 가장 적은 테이블 (동률이면 전체 인원 적은 곳 → 번호 작은 곳).
     *
     * @return array{isSuccess:bool, msg?:string, checked?:int, skipped?:int, skipped_names?:list<string>}
     */
    public function devCheckInAll(int $eventId): array
    {
        try {
            $event = EventRound::find($eventId);
            if ($event === null) {
                return helpersFailMessage('행사를 찾을 수 없습니다.');
            }

            $tables = RotationTable::where('event_id', $eventId)->orderBy('table_no')->get(['id', 'table_no']);
            if ($tables->isEmpty()) {
                return helpersFailMessage('테이블이 없어 체크인할 수 없습니다. 먼저 테이블을 생성해 주세요.');
            }

            $isOne = $event->isOneToOne();

            return DB::transaction(function () use ($eventId, $tables, $isOne): array {
                // 현재 테이블별 성별 인원 [table_id => ['M'=>n,'F'=>n]]
                $counts = [];
                foreach ($tables as $t) {
                    $counts[$t->id] = [Member::GENDER_MALE => 0, Member::GENDER_FEMALE => 0];
                }
                EventRoster::where('event_id', $eventId)
                    ->whereNotNull('checked_in_at')
                    ->whereNotNull('rotation_table_id')
                    ->get(['gender', 'rotation_table_id'])
                    ->each(function (EventRoster $r) use (&$counts): void {
                        $g = $r->gender === Member::GENDER_FEMALE ? Member::GENDER_FEMALE : Member::GENDER_MALE;
                        if (isset($counts[$r->rotation_table_id])) {
                            $counts[$r->rotation_table_id][$g]++;
                        }
                    });

                $pending = EventRoster::where('event_id', $eventId)
                    ->whereNull('checked_in_at')
                    ->orderBy('gender')
                    ->orderBy('id')
                    ->get();

                $checked      = 0;
                $skipped      = 0;
                $skippedNames = [];

                foreach ($pending as $roster) {
                    $gender = $roster->gender === Member::GENDER_FEMALE ? Member::GENDER_FEMALE : Member::GENDER_MALE;
                    $other  = $gender === Member::GENDER_FEMALE ? Member::GENDER_MALE : Member::GENDER_FEMALE;

                    $tableId = null;
                    if ($isOne) {
                        foreach ($tables as $t) {
                            if ($counts[$t->id][$gender] === 0) {
                                $tableId = $t->id;
                                break;
                            }
                        }
                    } else {
                        $best = null;
                        foreach ($tables as $t) {
                            $key = [$counts[$t->id][$gender], $counts[$t->id][$gender] + $counts[$t->id][$other], (int) $t->table_no];
                            if ($best === null || $key < $best[0]) {
                                $best = [$key, $t->id];
                            }
                        }
                        $tableId = $best[1];
                    }

                    if ($tableId === null) {
                        $skipped++;
                        $skippedNames[] = (string) $roster->name;
                        continue;
                    }

                    if ($roster->ticket_no === null) {
                        $roster->ticket_no = $this->nextTicketNo($eventId, $gender);
                    }
                    $roster->rotation_table_id = $tableId;
                    $roster->checked_in_at     = now();
                    $roster->save();

                    $counts[$tableId][$gender]++;
                    $checked++;
                }

                $msg                  = "더미 체크인 {$checked}명 완료" . ($skipped > 0 ? " (남은 자리가 없어 {$skipped}명 건너뜀)" : '');
                $res                  = helpersSuccessMessage($msg);
                $res['checked']       = $checked;
                $res['skipped']       = $skipped;
                $res['skipped_names'] = $skippedNames;

                return $res;
            });
        } catch (UniqueConstraintViolationException) {
            return helpersFailMessage('번호표가 겹쳤습니다. 다시 시도해 주세요.');
        } catch (\Throwable $th) {
            return helpersFailMessage($th->getMessage());
        }
    }

    /**
     * [개발용] 더미 좌석 배치용 테이블을 고른다.
     *
     * - 1:1(one): 그 성별이 아직 앉지 않은 테이블 중 테이블 번호가 가장 작은 곳. 없으면 null.
     * - 그 외(와인파티 등): 성별별 라운드로빈으로 순환 배정.
     *
     * @param \Illuminate\Support\Collection<int, \App\Models\RotationTable> $tables
     * @param array<int, array<string, bool>>                               $occupied
     * @param array<string, int>                                            $cursor
     */
    private function pickTableForSeed($tables, string $gender, bool $isOne, array $occupied, array &$cursor): ?\App\Models\RotationTable
    {
        if ($isOne) {
            foreach ($tables as $table) {
                if (empty($occupied[$table->id][$gender])) {
                    return $table;
                }
            }

            return null;
        }

        $count = $tables->count();
        $table = $tables[$cursor[$gender] % $count];
        $cursor[$gender]++;

        return $table;
    }

    /**
     * [개발용] 아직 쓰이지 않은 더미 전화번호(010 + 8자리)를 만든다.
     *
     * @param \Illuminate\Support\Collection<string, int> $usedPhones 사용 중인 번호 집합(flip). 생성한 번호를 넣어 갱신한다.
     */
    private function nextDummyPhone(\Illuminate\Support\Collection &$usedPhones): string
    {
        $seq = 10000000; // 01010000000 부터 순차
        do {
            $phone = '010' . $seq;
            $seq++;
        } while ($usedPhones->has($phone));

        $usedPhones->put($phone, true);

        return $phone;
    }
}
