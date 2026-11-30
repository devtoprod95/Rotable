<?php

namespace App\Http\Requests\Admin\Rotation;

/**
 * 로테이션 진행 화면에서 테이블 추가 (마지막 번호 뒤로 count 개, 비우면 1개 / table_no 를 주면 그 번호 1개).
 */
class SeatingTableAddRequest extends ApiFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'event_id' => 'required|integer',
            'count'    => 'nullable|integer|min:1|max:20',
            // 특정 번호 1개 추가 (빠진 중간 번호 채우기). 주면 count 는 무시한다.
            'table_no' => 'nullable|integer|min:1|max:999',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'count.min'    => '테이블은 1개 이상 추가할 수 있어요.',
            'count.max'    => '테이블은 한 번에 20개까지 추가할 수 있어요.',
            'table_no.min' => '테이블 번호는 1 이상이어야 해요.',
            'table_no.max' => '테이블 번호는 999 이하로 입력해 주세요.',
        ];
    }
}
