<?php

namespace App\Http\Controllers;

use App\Services\Rotation\OfflineIntroService;
use Illuminate\View\View;

/**
 * 오프라인 로테이블 소개 공개 페이지 — 비인증.
 * 소개 · 예정 일정 · 라인업 · 후기 · FAQ 를 한 페이지에서 보여준다. (온라인 소개 페이지 online.rotable.kr 의 오프라인판)
 */
class PublicOfflineController extends Controller
{
    public function __construct(protected OfflineIntroService $offlineIntroService)
    {
    }

    public function index(): View
    {
        return view('public.offline', [
            'schedules' => $this->offlineIntroService->upcoming(),
            'ended'     => $this->offlineIntroService->endedThisMonth(),
            'totals'    => $this->offlineIntroService->totals(),
            'platforms' => $this->offlineIntroService->platforms(),
            'images'    => $this->offlineIntroService->images(),
        ]);
    }
}
