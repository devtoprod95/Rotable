<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EventRound;
use App\Models\Member;
use App\Models\RotationSeat;
use App\Services\Rotation\RosterService;
use App\Services\TelegramNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class MemberAuthController extends Controller
{
    /** 입장등록이 가능한 행사 상태 (대기/진행/투표중) */
    private const REGISTRABLE_STATUSES = [
        EventRound::STATUS_PENDING,
        EventRound::STATUS_STARTED,
        EventRound::STATUS_VOTING,
    ];

    /**
     * 입장/등록 가능한 회차 목록을 셀렉트박스 옵션 형태로 반환.
     * - $statuses 에 해당하는 상태의 회차를 노출한다.
     * - $includeRecentClosed=true 이면 종료(X) 회차 중 event_time이 최근 2일 이내인 것도 추가로 노출한다.
     *
     * @param  array<int, string>  $statuses
     * @return array<int, array{id: int, label: string}>
     */
    private function roundOptions(array $statuses, bool $includeRecentClosed = false, bool $showAll = false): array
    {
        return EventRound::query()
            ->when(! $showAll, function ($outer) use ($statuses, $includeRecentClosed) {
                $outer->where(function ($query) use ($statuses, $includeRecentClosed) {
                    $query->whereIn('status', $statuses);

                    if ($includeRecentClosed) {
                        // 종료된 행사는 행사 일시 기준 접속 가능 기간(2일) 안의 것만 보인다.
                        $query->orWhere(function ($q) {
                            $q->where('status', EventRound::STATUS_CLOSED)
                                ->where('event_time', '>=', now()->subDays(EventRound::MEMBER_ACCESS_DAYS));
                        });
                    }
                });
            })
            ->get()
            // 현재 시각에서 event_time 이 가까운 순 (지난 행사/다가올 행사 구분 없이 절대 차이 기준, 같으면 최신 행사 먼저)
            ->sortBy([
                fn (EventRound $a, EventRound $b): int => abs($a->event_time->timestamp - now()->timestamp) <=> abs($b->event_time->timestamp - now()->timestamp),
                fn (EventRound $a, EventRound $b): int => $b->event_time->timestamp <=> $a->event_time->timestamp,
            ])
            ->values()
            ->map(fn (EventRound $round): array => [
                'id'    => $round->id,
                // 전체 보기(테스트)에서는 접속 기간이 지난 행사를 구분할 수 있게 표시한다.
                'label' => $round->label . ($showAll && $round->isMemberAccessExpired() ? ' [접속 마감]' : ''),
            ])
            ->all();
    }

    /**
     * 핸드폰 번호에서 하이픈/공백 등 숫자가 아닌 문자를 모두 제거한다.
     */
    private function normalizePhone(?string $phone): string
    {
        return preg_replace('/\D+/', '', (string) $phone);
    }

    /**
     * 입장등록 화면. 행사별 QR(/register/{행사id})로 진입하며 회차 선택은 하지 않는다.
     *
     * 등록할 수 없으면 event=null 과 함께 사유(unavailable)를 내려, 화면이 상황별 안내를 보여주게 한다.
     *  - none    : 행사 id 없이 접속 (QR 없이 직접 주소 입력 등)
     *  - missing : 존재하지 않는 행사 (잘못된/삭제된 QR)
     *  - closed  : 이미 종료된 행사
     * 등록 가능하면 행사 상태(status)를 함께 내려 상태별 안내 문구를 보여준다.
     */
    public function showRegister(?int $eventId = null): InertiaResponse
    {
        $event       = $eventId !== null ? EventRound::find($eventId) : null;
        $unavailable = match (true) {
            $eventId === null                                        => 'none',
            $event === null                                          => 'missing',
            ! in_array($event->status, self::REGISTRABLE_STATUSES, true) => 'closed',
            default                                                  => null,
        };

        return Inertia::render('Auth/Register', [
            'lifestyleOptions' => [
                'drinkCapacity'       => Member::drinkCapacityOptions(),
                'drinkFrequency'      => Member::drinkFrequencyOptions(),
                'friendMeetFrequency' => Member::friendMeetFrequencyOptions(),
                'religion'            => Member::religionOptions(),
                'outerPreference'     => Member::outerPreferenceOptions(),
                'innerPreference'     => Member::innerPreferenceOptions(),
            ],
            'event'       => $unavailable === null ? ['id' => $event->id, 'label' => $event->label, 'status' => $event->status] : null,
            // 1:1 소개팅이면서 음료 선택이 켜진 행사만 입장등록에서 음료를 고른다. (그 외/등록 불가 시 빈 목록)
            'drinks'      => $unavailable === null && $event->usesDrinks()
                ? $event->drinks()->get(['id', 'name'])
                : [],
            'unavailable' => $unavailable,
            'closedLabel' => $unavailable === 'closed' ? $event->label : null,
        ]);
    }

    /**
     * 입장등록 처리.
     */
    public function register(Request $request): RedirectResponse
    {
        // 하이픈 등 비숫자 제거 후 검증한다. (예: 010-1234-5678 → 01012345678)
        $request->merge(['phone' => $this->normalizePhone($request->input('phone'))]);

        // 출생연도·키·직업은 체크인 명단(필수 입력)에서 가져온다. 클라이언트가 보낸 값은 쓰지 않는다.
        $rosterService = app(RosterService::class);
        $gender        = (string) $request->input('gender');
        $ticket        = $rosterService->normalizeTicket($request->input('name'));
        $fromRoster    = [];
        if ((int) $request->input('event_id') > 0 && $ticket !== null
            && in_array($gender, [Member::GENDER_MALE, Member::GENDER_FEMALE], true)) {
            $fromRoster = $rosterService->profileForTicket((int) $request->input('event_id'), $gender, $ticket);
        }
        $request->merge([
            'birth_year' => $fromRoster['birth_year'] ?? null,
            'height'     => $fromRoster['height'] ?? null,
            'job'        => isset($fromRoster['job']) ? mb_substr($fromRoster['job'], 0, 50) : null,
        ]);

        // 1:1 소개팅이고 음료 선택이 켜져 있으며 음료가 등록되어 있으면 음료 선택이 필수다. (음료가 하나도 없으면 막지 않는다)
        $drinkEvent    = (int) $request->input('event_id') > 0 ? EventRound::find((int) $request->input('event_id')) : null;
        $drinkRequired = $drinkEvent !== null && $drinkEvent->usesDrinks() && $drinkEvent->drinks()->exists();

        $rules = [
            'event_drink_id' => $drinkRequired
                ? ['required', 'integer', Rule::exists('event_drinks', 'id')->where('event_id', $drinkEvent->id)]
                : ['nullable'],
            'event_id' => [
                'required',
                'integer',
                Rule::exists('event_rounds', 'id')->whereIn('status', self::REGISTRABLE_STATUSES),
            ],
            'phone'    => [
                'required',
                'string',
                'regex:/^010\d{8}$/',
                Rule::unique('members', 'phone')->where(
                    fn ($query) => $query->where('event_id', $request->input('event_id'))
                ),
            ],
            // 번호표: 호스트가 체크인 때 부여한 번호(같은 행사·같은 성별)로만 입장등록할 수 있다.
            // 체크인 명단에 없거나, 이미 그 번호로 입장등록한 사람이 있으면 거부한다.
            'name'       => [
                'bail', 'required', 'string', 'max:50', 'regex:/^\d+$/',
                function (string $attribute, mixed $value, \Closure $fail) use ($request) {
                    $eventId = (int) $request->input('event_id');
                    $gender  = (string) $request->input('gender');
                    if ($eventId <= 0 || ! in_array($gender, [Member::GENDER_MALE, Member::GENDER_FEMALE], true)) {
                        return; // 회차/성별 오류는 각자의 규칙 메시지로 안내한다.
                    }

                    $check = app(RosterService::class)->checkRegistrableTicket($eventId, $gender, $value);
                    if (! $check['ok']) {
                        $fail($check['message']);
                    }
                },
            ],
            'password'   => ['required', 'string', 'size:4'],
            'gender'     => ['required', Rule::in([Member::GENDER_MALE, Member::GENDER_FEMALE])],
            'birth_year' => ['required', 'integer'],
            'job'        => ['required', 'string', 'max:50'],
            'height'     => ['required', 'integer'],
            'mbti'       => ['required', 'string', 'size:4'],
            'region'     => ['required', 'string', 'max:50'],
            'is_smoker'  => ['required', 'boolean'],
            // 추가 프로필 (모든 유형 공통 필수) — 이상형/장점/취미/TMI
            'ideal_type' => ['required', 'string', 'max:100'],
            'merit'      => ['required', 'string', 'max:100'],
            'hobby'      => ['required', 'string', 'max:100'],
            'tmi'        => ['required', 'string', 'max:100'],
            // 생활 습관 — 정해진 선택지만 허용
            'drink_capacity'        => ['required', Rule::in(Member::drinkCapacityOptions())],
            'drink_frequency'       => ['required', Rule::in(Member::drinkFrequencyOptions())],
            'has_pet'               => ['required', 'boolean'],
            'friend_meet_frequency' => ['required', Rule::in(Member::friendMeetFrequencyOptions())],
            // 종교 · 이상형 조건 — 정해진 선택지만 허용
            'religion'              => ['required', Rule::in(Member::religionOptions())],
            'outer_preference'      => ['required', 'array', 'min:1', Member::exclusiveAnyRule()],
            'outer_preference.*'    => ['distinct', Rule::in(Member::outerPreferenceOptions())],
            'inner_preference'      => ['required', 'array', 'min:1', Member::exclusiveAnyRule()],
            'inner_preference.*'    => ['distinct', Rule::in(Member::innerPreferenceOptions())],
        ];

        $validated = $request->validate($rules, [
            'event_id.required'          => '행사 정보가 올바르지 않습니다. QR코드로 다시 접속해주세요.',
            'event_id.exists'            => '입장등록이 가능한 행사가 아닙니다.',
            'phone.required'             => '핸드폰 번호를 입력해주세요.',
            'phone.regex'                => '핸드폰 번호는 010으로 시작하는 11자리 숫자여야 합니다.',
            'phone.unique'               => '해당 회차에 이미 등록된 핸드폰 번호입니다.',
            'name.required'              => '번호표를 입력해주세요.',
            'event_drink_id.required'    => '음료를 선택해주세요.',
            'event_drink_id.exists'      => '선택한 음료가 올바르지 않습니다.',
            'name.string'                => '번호표는 숫자만 입력해주세요.',
            'name.regex'                 => '번호표는 숫자만 입력해주세요.',
            'password.required'          => '비밀번호를 입력해주세요.',
            'password.size'              => '비밀번호는 4자리로 입력해주세요.',
            'gender.required'            => '성별을 선택해주세요.',
            'gender.in'                  => '성별 선택이 올바르지 않습니다.',
            'birth_year.required'        => '체크인 명단에 출생연도가 없어요. 호스트에게 문의해 주세요.',
            'job.required'               => '체크인 명단에 직업이 없어요. 호스트에게 문의해 주세요.',
            'height.required'            => '체크인 명단에 키가 없어요. 호스트에게 문의해 주세요.',
            'mbti.required'              => 'MBTI를 입력해주세요.',
            'mbti.size'                  => 'MBTI는 4글자로 입력해주세요.',
            'region.required'            => '지역/거주지를 입력해주세요.',
            'is_smoker.required'         => '흡연 여부를 선택해주세요.',
            'rotation_table_id.required' => '앉아 계신 테이블을 선택해주세요.',
            'rotation_table_id.exists'   => '선택한 테이블이 올바르지 않습니다.',
            'ideal_type.required'        => '이상형을 입력해주세요.',
            'merit.required'             => '나의 장점을 입력해주세요.',
            'hobby.required'             => '취미/요즘 빠진 것을 입력해주세요.',
            'tmi.required'               => 'TMI를 입력해주세요.',
            'drink_capacity.required'        => '주량을 선택해주세요.',
            'drink_capacity.in'              => '주량 선택이 올바르지 않습니다.',
            'drink_frequency.required'       => '평균 음주 횟수를 선택해주세요.',
            'drink_frequency.in'             => '평균 음주 횟수 선택이 올바르지 않습니다.',
            'has_pet.required'               => '애완동물 여부를 선택해주세요.',
            'friend_meet_frequency.required' => '친구 약속 빈도를 선택해주세요.',
            'friend_meet_frequency.in'       => '친구 약속 빈도 선택이 올바르지 않습니다.',
            'religion.required'              => '종교를 선택해주세요.',
            'religion.in'                    => '종교 선택이 올바르지 않습니다.',
            'outer_preference.required'      => '외적 조건을 선택해주세요.',
            'outer_preference.min'           => '외적 조건을 선택해주세요.',
            'outer_preference.*.in'          => '외적 조건 선택이 올바르지 않습니다.',
            'inner_preference.required'      => '내적 조건을 선택해주세요.',
            'inner_preference.min'           => '내적 조건을 선택해주세요.',
            'inner_preference.*.in'          => '내적 조건 선택이 올바르지 않습니다.',
        ]);

        // 기준(홈) 테이블은 참가자가 고르지 않고, 체크인 때 관리자가 지정해 만든 좌석을 따른다.
        // 번호표(같은 행사·같은 성별)로 그 좌석을 찾는다. 좌석이 없으면 등록을 막는다.
        $assignedSeat = app(RosterService::class)->seatForTicket(
            (int) $validated['event_id'],
            (string) $validated['gender'],
            (int) $validated['name'],
        );
        if ($assignedSeat === null) {
            return back()->withErrors([
                'name' => '아직 자리(테이블)가 배정되지 않았어요. 호스트에게 테이블 안내를 받은 뒤 다시 시도해 주세요.',
            ])->withInput();
        }

        // 회원과 기준 좌석은 한 트랜잭션으로 만든다. (좌석 생성 실패 시 좌석 없는 회원이 남지 않도록)
        $member = DB::transaction(function () use ($validated, $drinkRequired, $assignedSeat): Member {
            $member = Member::create([
                'event_id'   => $validated['event_id'],
                'phone'      => $validated['phone'],
                // 번호표는 숫자로 정규화해 저장한다. ("03" → "3") — 체크인 명단의 번호와 같은 형태로 맞춘다.
                'name'       => (string) (int) $validated['name'],
                'password'   => $validated['password'],
                'gender'     => $validated['gender'],
                'birth_year' => $validated['birth_year'],
                'job'        => $validated['job'],
                'height'     => $validated['height'],
                'mbti'       => strtoupper($validated['mbti']),
                'region'     => $validated['region'],
                'is_smoker'  => $validated['is_smoker'],
                // 추가 프로필 (공통)
                'ideal_type' => $validated['ideal_type'],
                'merit'      => $validated['merit'],
                'hobby'      => $validated['hobby'],
                'tmi'        => $validated['tmi'],
                // 생활 습관
                'drink_capacity'        => $validated['drink_capacity'],
                'drink_frequency'       => $validated['drink_frequency'],
                'has_pet'               => $validated['has_pet'],
                'friend_meet_frequency' => $validated['friend_meet_frequency'],
                // 종교 · 이상형 조건
                'religion'              => $validated['religion'],
                // 고른 순서와 무관하게 선택지 목록 순서로 저장한다.
                'outer_preference'      => Member::sortByOptions($validated['outer_preference'], Member::outerPreferenceOptions()),
                'inner_preference'      => Member::sortByOptions($validated['inner_preference'], Member::innerPreferenceOptions()),
                // 선택한 음료 (1:1 소개팅만, 그 외는 null)
                'event_drink_id' => $drinkRequired ? (int) $validated['event_drink_id'] : null,
                // 신청 플랫폼: 사용자가 고르지 않고, 연결 키(행사·성별·번호표)로 찾은 체크인 명단의 값을 쓴다.
                'platform'   => app(RosterService::class)->platformForTicket(
                    (int) $validated['event_id'],
                    (string) $validated['gender'],
                    (int) $validated['name'],
                ),
            ]);

            // 체크인 때 만들어진 기준(홈) 좌석에 회원을 연결한다. (테이블은 좌석에만 저장한다)
            // 좌석은 current_round 공식으로 턴 자리를 계산하므로,
            // 로테이션이 이미 시작된(S/V) 뒤 중간 입장이어도 이 좌석이 현재 턴부터 자동 반영된다.
            // 동시에 같은 번호표로 두 번 등록되는 경합은 members 의 번호표 유니크와 아래 잠금 재확인으로 막는다.
            $seat = RotationSeat::whereKey($assignedSeat->id)->lockForUpdate()->first();
            if ($seat === null || $seat->member_id !== null) {
                throw ValidationException::withMessages(['name' => '이미 입장등록된 번호표입니다. 번호표를 다시 확인해주세요.']);
            }
            $seat->member_id = $member->id;
            $seat->save();

            return $member;
        });

        Auth::guard('web')->login($member);
        $member->forceFill(['last_login_at' => now()])->saveQuietly();
        $request->session()->regenerate();
        $request->session()->forget('admin_impersonating');
        // 로그인 유지 시간은 마지막 활동이 아니라 이 시각부터 센다. (EnsureMemberAccessAllowed)
        $request->session()->put(\App\Http\Middleware\EnsureMemberAccessAllowed::LOGIN_AT_KEY, now()->timestamp);

        // 음료를 골랐다면 관리자 로테이션 진행 화면에 실시간으로 알린다.
        if ($member->event_drink_id !== null) {
            broadcast(new \App\Events\MemberDrinkChosen($member));
        }

        return redirect()->route('home');
    }

    /**
     * 문의하기 전용 화면 (입장/입장등록에서만 이동).
     * 기존 문의 폼(ContactForm)을 담은 독립 페이지.
     */
    public function showContact(): InertiaResponse
    {
        return Inertia::render('Auth/Contact');
    }

    /**
     * 입장(로그인) 화면.
     */
    public function showLogin(): InertiaResponse
    {
        return Inertia::render('Auth/Login', [
            // [테스트] /login?all=1 — 접속 기간이 지난 행사까지 전체 목록을 보여 접속 불가 안내를 확인한다.
            //  (운영 환경에서는 관리자로 로그인한 상태에서만 동작)
            'rounds' => $this->roundOptions(
                [EventRound::STATUS_STARTED, EventRound::STATUS_PENDING, EventRound::STATUS_VOTING],
                true,
                request()->boolean('all') && (! app()->isProduction() || auth('admin')->check()),
            ),
        ]);
    }

    /**
     * 입장 처리. 회차 + 핸드폰 번호 + 비밀번호로 인증한다.
     * (핸드폰 번호는 회차별로 중복될 수 있으므로 회차가 인증 조건에 포함된다.)
     */
    public function login(Request $request): RedirectResponse
    {
        // 하이픈 등 비숫자 제거 후 검증/인증한다.
        $request->merge(['phone' => $this->normalizePhone($request->input('phone'))]);

        $validated = $request->validate([
            'event_id' => ['required', 'integer', 'exists:event_rounds,id'],
            'phone'    => ['required', 'string', 'regex:/^010\d{8}$/'],
            'password' => ['required', 'string'],
        ], [
            'event_id.required' => '회차를 선택해주세요.',
            'event_id.exists'   => '선택한 회차가 올바르지 않습니다.',
            'phone.required'    => '핸드폰 번호를 입력해주세요.',
            'phone.regex'       => '핸드폰 번호는 010으로 시작하는 11자리 숫자여야 합니다.',
            'password.required' => '비밀번호를 입력해주세요.',
        ]);

        // 비밀번호를 평문 저장하므로 Hash 기반 attempt() 대신 직접 비교한다.
        $member = Member::query()
            ->where('event_id', $validated['event_id'])
            ->where('phone', $validated['phone'])
            ->first();

        if ($member === null || ! hash_equals($member->password, $validated['password'])) {
            throw ValidationException::withMessages([
                'phone' => '회차, 핸드폰 번호 또는 비밀번호가 일치하지 않습니다.',
            ]);
        }

        // 이탈(환불) 처리된 참가자는 입장할 수 없다.
        if ($member->isLeft()) {
            throw ValidationException::withMessages([
                'phone' => '이탈 처리된 참가자는 입장할 수 없어요. 운영진에게 문의해 주세요.',
            ]);
        }

        // 종료된 행사는 행사 일시 + 2일까지만 접속할 수 있다.
        if (EventRound::find($member->event_id)?->isMemberAccessExpired()) {
            throw ValidationException::withMessages([
                'phone' => '이 행사는 접속 가능 기간(행사 후 ' . EventRound::MEMBER_ACCESS_DAYS . '일)이 지나 더 이상 접속할 수 없어요.',
            ]);
        }

        Auth::guard('web')->login($member);
        $member->forceFill(['last_login_at' => now()])->saveQuietly();
        $request->session()->regenerate();
        $request->session()->forget('admin_impersonating');
        // 로그인 유지 시간은 마지막 활동이 아니라 이 시각부터 센다. (EnsureMemberAccessAllowed)
        $request->session()->put(\App\Http\Middleware\EnsureMemberAccessAllowed::LOGIN_AT_KEY, now()->timestamp);

        return redirect()->intended(route('home'));
    }

    /**
     * 로그아웃 처리.
     */
    public function logout(Request $request): RedirectResponse
    {
        // web(회원) guard만 로그아웃한다.
        // session()->invalidate()는 세션 전체를 날려 admin guard 로그인까지 풀리므로 사용하지 않는다.
        Auth::guard('web')->logout();
        $request->session()->regenerate();
        $request->session()->forget('admin_impersonating');

        return redirect()->route('landing');
    }

    /**
     * 관리자 문의하기 — 게스트가 운영진에게 남기는 문의를 텔레그램으로 전송한다.
     * (입장 가능한 회차가 없을 때 등, 입장/등록 화면에서 호출)
     *
     * 텔레그램 미설정/전송 실패 시에도 사용자에게는 접수 성공으로 응답한다.
     * (로그로만 남기고, 외부 연동 상태를 사용자에게 노출하지 않음)
     */
    public function contact(Request $request): JsonResponse
    {
        // 연락처는 휴대폰 번호만 받는다. 하이픈/공백 제거 후 검증한다. (예: 010-1234-5678 → 01012345678)
        $request->merge(['contact' => $this->normalizePhone($request->input('contact'))]);

        $validated = $request->validate([
            'contact' => ['required', 'string', 'regex:/^010\d{8}$/'],
            'message' => ['required', 'string', 'max:1000'],
            'name'    => ['nullable', 'string', 'max:50'],
        ], [
            'contact.required' => '연락 받으실 휴대폰 번호를 입력해주세요.',
            'contact.regex'    => '휴대폰 번호는 010으로 시작하는 11자리 숫자여야 합니다.',
            'message.required' => '문의 내용을 입력해주세요.',
        ]);

        $name    = trim((string) ($validated['name'] ?? ''));
        $contact = $validated['contact']; // 이미 숫자만 남은 번호
        $message = trim($validated['message']);

        $text = implode("\n", array_filter([
            '📩 <b>[로테이블 문의]</b>',
            '',
            $name !== '' ? '🙋 <b>이름</b> : ' . e($name) : null,
            '📞 <b>휴대폰</b> : ' . e($contact),
            '💬 <b>내용</b> : ' . e($message),
            '🕒 <b>시간</b> : ' . now()->format('Y-m-d H:i'),
        ]));

        TelegramNotifier::fromConfig()->send($text);

        return response()->json([
            'ok'  => true,
            'msg' => '문의가 접수되었어요. 빠르게 연락드릴게요!',
        ]);
    }
}
