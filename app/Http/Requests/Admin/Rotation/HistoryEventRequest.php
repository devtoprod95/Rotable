<?php

namespace App\Http\Requests\Admin\Rotation;

use Illuminate\Foundation\Http\FormRequest;

class HistoryEventRequest extends FormRequest
{
    protected $redirectRoute = 'admin.rotation.history.event';

    /** @return array<string, string> */
    public function rules(): array
    {
        if (! $this->hasAny(['base_event_id', 'member_id', 'event_id'])) {
            return [];
        }

        return [
            'base_event_id' => 'required|integer|exists:event_rounds,id',
            'member_id'     => 'required_with:event_id|nullable|integer|min:1',
            'event_id'      => 'nullable|integer|exists:event_rounds,id',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'base_event_id.*' => '기준 회차를 선택해 주세요.',
            'member_id.*'     => '기준 회차 명단에서 회원을 선택해 주세요.',
            'event_id.*'      => '조회 회차를 선택해 주세요.',
        ];
    }
}
