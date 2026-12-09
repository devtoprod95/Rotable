<?php

namespace App\Http\Controllers\Rotation;

use App\Http\Requests\Admin\Rotation\SeatingEventRequest;
use App\Services\Rotation\AfterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 1:1 애프터 — 관리자 결과 조회 / 선택 마감. (규칙은 AfterService)
 */
class AfterController extends RotationBaseController
{
    public function __construct(
        Request $request,
        protected AfterService $afterService,
    ) {
        parent::__construct($request);
    }

    /**
     * 애프터 결과(서로 선택한 쌍 · 한쪽만 선택 · 미선택). 마감 전에도 현재까지의 선택으로 보여준다.
     */
    public function afterList(int $id): JsonResponse
    {
        return response()->json($this->afterService->resultList($id));
    }

    /**
     * 애프터 선택 마감. 마감하면 참가자 화면에 상호 선택한 상대의 번호가 공개된다.
     */
    public function afterClose(SeatingEventRequest $request): JsonResponse
    {
        return $this->respond($this->afterService->close((int) $request->validated('event_id')));
    }
}
