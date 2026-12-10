<?php

namespace App\Http\Requests\Admin\Rotation;

use App\Models\EventRoster;
use Illuminate\Validation\Rule;

/**
 * 신청자 결제 유형 변경 (정가 / 얼리버드 / 무료 / 계좌이체). 계좌이체는 받은 금액(paid_amount)을 함께 보낸다.
 */
class RosterPayTypeRequest extends ApiFormRequest
{
    /**
     * 금액의 쉼표·"원" 은 지운다.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('paid_amount')) {
            $this->merge(['paid_amount' => $this->cleanNumber($this->input('paid_amount'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pay_type'    => ['required', Rule::in(array_keys(EventRoster::payTypeOptions()))],
            'paid_amount' => ['nullable', 'required_if:pay_type,' . EventRoster::PAY_TRANSFER, 'integer', 'min:0', 'max:10000000'],
        ];
    }

    /**
     * 계좌이체 금액. 계좌이체가 아니면 null (서비스가 무시한다).
     */
    public function paidAmount(): ?int
    {
        $value = $this->validated('paid_amount');

        return $value !== null ? (int) $value : null;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pay_type.required'       => '결제 유형을 선택해 주세요.',
            'pay_type.in'             => '결제 유형이 올바르지 않습니다.',
            'paid_amount.required_if' => '계좌이체로 받은 결제 금액을 입력해 주세요.',
            'paid_amount.integer'     => '결제 금액은 0 이상의 숫자(원)로 입력해 주세요.',
            'paid_amount.min'         => '결제 금액은 0 이상의 숫자(원)로 입력해 주세요.',
            'paid_amount.max'         => '결제 금액이 너무 큽니다.',
        ];
    }
}
