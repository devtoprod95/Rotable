<?php

namespace App\Http\Requests\Admin\Rotation;

use App\Models\Member;
use Illuminate\Validation\Rule;

/**
 * 방문 통계 — 방문 횟수 구간별 사람 목록 조회.
 *  - visit_count : 2~5 = 정확히 그 횟수, 6 = 6번 이상
 *  - gender      : M | F | 비우면 전체
 */
class VisitPeopleRequest extends ApiFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'visit_count' => ['required', 'integer', 'min:2', 'max:6'],
            'gender'      => ['nullable', Rule::in([Member::GENDER_MALE, Member::GENDER_FEMALE])],
        ];
    }
}
