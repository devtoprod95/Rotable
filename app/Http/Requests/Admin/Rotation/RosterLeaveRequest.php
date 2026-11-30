<?php

namespace App\Http\Requests\Admin\Rotation;

use App\Models\EventPayback;
use Illuminate\Validation\Rule;

/**
 * 참석자 이탈(환불) 처리. refund_rate 를 비우면 환불 없이 이탈만 처리한다.
 */
class RosterLeaveRequest extends ApiFormRequest
{
    /**
     * 빈 값은 null(환불 없음)로 본다.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['refund_rate' => $this->cleanNumber($this->input('refund_rate'))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'refund_rate' => ['nullable', 'integer', Rule::in(array_keys(EventPayback::rateOptions()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'refund_rate.integer' => '환불 비율이 올바르지 않습니다.',
            'refund_rate.in'      => '환불 비율은 80% 또는 100%만 선택할 수 있습니다.',
        ];
    }
}
