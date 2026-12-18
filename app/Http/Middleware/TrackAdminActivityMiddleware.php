<?php

namespace App\Http\Middleware;

use App\Enums\Admin;
use Illuminate\Http\Request;
use Illuminate\Session\CacheBasedSessionHandler;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redis;
use Closure;

class TrackAdminActivityMiddleware
{
    private const TTL = 600; // 10분

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('admin');
        $admin = $guard->user();
        if ($admin && $admin->is_active == Admin::INACTIVE->value) {
            $guard->logout();
            $request->session()->forget('impersonator_id');
            $request->session()->regenerate();
        }

        if (
            $request->isMethod('GET') &&
            !$request->ajax() &&
            !$request->expectsJson() &&
            $guard->check()
        ) {
            $this->updateActivity($request);
        }

        $response = $next($request);
        $session  = $request->session();
        $handler  = $session->getHandler();

        // 로그인·로그아웃 처리 후 StartSession이 저장할 Redis 세션과 쿠키의 만료 시간을 맞춘다.
        if ($guard->check() && $handler instanceof CacheBasedSessionHandler) {
            $minutes = config('session.admin_lifetime');
            $session->setHandler(new CacheBasedSessionHandler($handler->getCache(), $minutes));
            config(['session.lifetime' => $minutes]);
        }

        return $response;
    }

    private function updateActivity(Request $request): void
    {
        $user = Auth::guard('admin')->user();
        $key  = "online_admin:{$user->id}";

        Redis::hmset($key, [
            'id'             => $user->id,
            'name'           => $user->name,
            'current_page'   => $request->path(),
            'last_active_at' => now()->toDateTimeString(),
        ]);

        Redis::expire($key, self::TTL);
    }
}
