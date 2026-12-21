<?php

namespace App\Http\Requests\Admin\Rotation;

use App\Models\EventRound;

/**
 * 매칭 종료(1:1은 결과 발표 예약) — 대상 행사 + 결과 발표까지 기다릴 분(선택).
 */
class SeatingCloseVotingRequest extends SeatingEventRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return parent::rules() + [
            'action'  => 'required|in:schedule,publish',
            'minutes' => 'nullable|integer|min:' . EventRound::CLOSING_MIN_MINUTES . '|max:' . EventRound::CLOSING_MAX_MINUTES,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'action.required' => '화면을 새로고침하고 매칭 종료 상태를 다시 확인해 주세요.',
            'minutes.integer' => '결과 발표까지의 시간은 숫자로 입력해 주세요.',
            'minutes.min'     => '결과 발표는 최소 ' . EventRound::CLOSING_MIN_MINUTES . '분 뒤부터 설정할 수 있어요.',
            'minutes.max'     => '결과 발표는 최대 ' . EventRound::CLOSING_MAX_MINUTES . '분 뒤까지 설정할 수 있어요.',
        ];
    }
}
