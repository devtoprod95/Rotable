<?php

namespace App\Http\Requests\Admin\Rotation;

/**
 * 0턴 테이블 최적화 — apply 가 true 면 저장하고, 아니면 미리보기만 한다.
 */
class SeatingAutoArrangeRequest extends ApiFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'event_id' => 'required|integer',
            'apply'    => 'nullable|boolean',
        ];
    }
}
