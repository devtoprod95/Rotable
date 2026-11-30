<?php

namespace App\Http\Requests\Admin\Rotation;

/**
 * 로테이션 진행 화면에서 테이블 1개 삭제.
 */
class SeatingTableDeleteRequest extends ApiFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'event_id' => 'required|integer',
            'table_id' => 'required|integer',
        ];
    }
}
