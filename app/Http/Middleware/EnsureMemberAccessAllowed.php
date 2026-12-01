<?php

namespace App\Http\Middleware;

use App\Models\EventRound;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * 종료된 행사의 회원 접속 가능 기간(행사 일시 + EventRound::MEMBER_ACCESS_DAYS 일)이 지나면 접속을 막는다.
 * - 이미 로그인해 있던 회원도 다음 요청에서 로그아웃시키고 로그인 화면으로 보낸다.
 * - 이탈(환불) 처리된 회원도 같은 방식으로 로그아웃시킨다.
 * - 로그인한 시각부터 정해진 시간(auth.member_login_minutes, 기본 120분)이 지나면 활동 중이어도 로그아웃시킨다.
 * - 관리자가 "회원으로 로그인"한 세션(admin_impersonating)은 확인용이므로 제한하지 않는다.
 */
class EnsureMemberAccessAllowed
{
    /** 참가자가 로그인한 시각(unix timestamp)을 담는 세션 키 */
    public const LOGIN_AT_KEY = 'member_logged_in_at';

    public function handle(Request $request, Closure $next): Response
    {
        $member = $request->user('web');

        if ($member === null || $request->session()->get('admin_impersonating') === true) {
            return $next($request);
        }

        // 로그인 유지 시간: 로그인한 시각부터 config('auth.member_login_minutes') 분이 지나면 활동 중이어도 로그아웃한다.
        // (로그인 시각 기록이 없는 예전 세션도 다시 로그인하게 한다)
        $minutes = (int) config('auth.member_login_minutes', 120);
        if ($minutes > 0) {
            $loggedInAt = (int) $request->session()->get(self::LOGIN_AT_KEY, 0);
            if ($loggedInAt === 0 || now()->timestamp - $loggedInAt > $minutes * 60) {
                Auth::guard('web')->logout();
                $request->session()->forget(self::LOGIN_AT_KEY);
                $request->session()->regenerate();

                return redirect()->route('member.login')
                    ->with('error', "로그인 후 {$minutes}분이 지나 자동으로 로그아웃됐어요. 다시 로그인해 주세요.");
            }
        }

        // 이미 로그인해 있던 회원이 이탈 처리되면 다음 요청에서 바로 로그아웃시킨다.
        if ($member->isLeft()) {
            Auth::guard('web')->logout();
            $request->session()->regenerate();

            return redirect()->route('member.login')
                ->with('error', '이탈 처리된 참가자는 입장할 수 없어요. 운영진에게 문의해 주세요.');
        }

        $event = $request->attributes->get('member_event') ?? EventRound::find($member->event_id);

        if ($event?->isMemberAccessExpired()) {
            // web(회원) guard 만 로그아웃한다. (관리자 로그인은 유지)
            Auth::guard('web')->logout();
            $request->session()->regenerate();

            return redirect()->route('member.login')
                ->with('error', '접속 가능 기간(행사 후 ' . EventRound::MEMBER_ACCESS_DAYS . '일)이 지나 더 이상 접속할 수 없어요.');
        }

        return $next($request);
    }
}
