<?php

namespace App\Http\Requests\Admin\Rotation;

use App\Services\Rotation\MonthlyRevenueService;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Validator;

/**
 * 손익 현황 조회 기간.
 *  - mode=month : month=YYYY-MM
 *  - mode=year  : year=YYYY
 *  - mode=range : from=YYYY-MM-DD, to=YYYY-MM-DD (최대 MonthlyRevenueService::MAX_MONTHS 개월)
 */
class MonthlyRevenueDataRequest extends ApiFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'mode'  => ['required', 'in:month,year,range'],
            'month' => ['required_if:mode,month', 'nullable', 'date_format:Y-m'],
            'year'  => ['required_if:mode,year', 'nullable', 'integer', 'min:2000', 'max:2100'],
            'from'  => ['required_if:mode,range', 'nullable', 'date_format:Y-m-d'],
            'to'    => ['required_if:mode,range', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /**
     * 기간 조회는 최대 개월 수를 넘지 않게 한다. (행사마다 매출을 계산하므로)
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('mode') !== 'range' || $validator->errors()->isNotEmpty()) {
                    return;
                }
                $from = CarbonImmutable::parse($this->input('from'))->startOfMonth();
                $to   = CarbonImmutable::parse($this->input('to'))->startOfMonth();
                if ((int) $from->diffInMonths($to) + 1 > MonthlyRevenueService::MAX_MONTHS) {
                    $validator->errors()->add('to', '기간은 최대 ' . MonthlyRevenueService::MAX_MONTHS . '개월까지 조회할 수 있습니다.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mode.in'           => '조회 방식이 올바르지 않습니다.',
            'month.*'           => '조회할 월을 선택해 주세요.',
            'year.*'            => '조회할 연도를 선택해 주세요.',
            'from.*'            => '시작일을 선택해 주세요.',
            'to.after_or_equal' => '종료일은 시작일 이후로 선택해 주세요.',
            'to.*'              => '종료일을 선택해 주세요.',
        ];
    }
}
