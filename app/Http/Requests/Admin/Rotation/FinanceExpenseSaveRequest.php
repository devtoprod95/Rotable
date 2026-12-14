<?php

namespace App\Http\Requests\Admin\Rotation;

use App\Models\FinanceExpense;
use Illuminate\Validation\Rule;

/**
 * 운영 지출 추가/수정. type 으로 지출(-)/수입(+)을 고른다. 금액의 쉼표·공백·"원"만 지운다. (마이너스·소수점 등이 섞이면 거부)
 */
class FinanceExpenseSaveRequest extends ApiFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'   => trim((string) $this->input('name', '')),
            'memo'   => trim((string) $this->input('memo', '')) ?: null,
            'amount' => $this->cleanNumber($this->input('amount')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'spent_on' => ['required', 'date_format:Y-m-d'],
            'type'     => ['required', Rule::in(array_keys(FinanceExpense::typeOptions()))],
            'category' => ['required', Rule::in(FinanceExpense::CATEGORIES)],
            'name'     => ['required', 'string', 'max:50'],
            'amount'   => ['required', 'integer', 'min:0', 'max:1000000000'],
            'memo'     => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'spent_on.*'      => '지출일을 선택해 주세요.',
            'type.*'          => '지출(-) 또는 수입(+)을 선택해 주세요.',
            'category.*'      => '분류를 선택해 주세요.',
            'name.required'   => '항목명을 입력해 주세요.',
            'name.max'        => '항목명은 50자 이내로 입력해 주세요.',
            'amount.required' => '금액을 입력해 주세요.',
            'amount.integer'  => '금액은 0 이상의 정수(원)로 입력해 주세요.',
            'amount.min'      => '금액은 0 이상의 정수(원)로 입력해 주세요.',
            'amount.max'      => '금액이 너무 큽니다.',
            'memo.max'        => '메모는 200자 이내로 입력해 주세요.',
        ];
    }
}
