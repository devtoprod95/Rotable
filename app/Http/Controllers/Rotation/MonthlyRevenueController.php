<?php

namespace App\Http\Controllers\Rotation;

use App\Http\Requests\Admin\Rotation\FinanceExpenseSaveRequest;
use App\Http\Requests\Admin\Rotation\MonthlyRevenueDataRequest;
use App\Models\FinanceExpense;
use App\Services\Rotation\MonthlyRevenueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 손익 현황 — 행사 순이익(매출 화면과 같은 계산) 합계 - 운영 지출 = 최종 순이익. 월 · 연 · 기간 단위로 본다.
 */
class MonthlyRevenueController extends RotationBaseController
{
    public function __construct(
        Request $request,
        protected MonthlyRevenueService $monthlyRevenueService,
    ) {
        parent::__construct($request);
    }

    /**
     * 손익 현황 화면.
     */
    public function monthlyIndex(): View
    {
        return view('admin.rotation.monthlyRevenue', [
            'categories'   => FinanceExpense::CATEGORIES,
            'typeOptions'  => FinanceExpense::typeOptions(),
            'maxMonths'    => MonthlyRevenueService::MAX_MONTHS,
            // [운영 전용] 개발 DB 덮어쓰기 패널 (최고관리자 · 운영 · DEV_DB_* 설정 시)
            'canSyncToDev' => $this->canSyncToDev(),
        ]);
    }

    /**
     * 기간 매출 데이터 (ajax).
     */
    public function monthlyData(MonthlyRevenueDataRequest $request): JsonResponse
    {
        [$start, $end, $label] = $this->monthlyRevenueService->period(
            (string) $request->validated('mode'),
            $request->validated('month'),
            $request->validated('year') !== null ? (string) $request->validated('year') : null,
            $request->validated('from'),
            $request->validated('to'),
        );

        return response()->json($this->monthlyRevenueService->summary($start, $end, $label));
    }

    /**
     * 운영 지출 추가.
     */
    public function expenseStore(FinanceExpenseSaveRequest $request): JsonResponse
    {
        return $this->respond($this->monthlyRevenueService->saveExpense(null, $request->validated()));
    }

    /**
     * 운영 지출 수정.
     */
    public function expenseUpdate(FinanceExpenseSaveRequest $request, int $expenseId): JsonResponse
    {
        return $this->respond($this->monthlyRevenueService->saveExpense($expenseId, $request->validated()));
    }

    /**
     * 운영 지출 삭제.
     */
    public function expenseDelete(int $expenseId): JsonResponse
    {
        return $this->respond($this->monthlyRevenueService->deleteExpense($expenseId));
    }
}
