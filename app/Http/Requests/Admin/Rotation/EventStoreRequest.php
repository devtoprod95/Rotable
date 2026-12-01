<?php

namespace App\Http\Requests\Admin\Rotation;

use App\Models\EventRound;
use Illuminate\Validation\Rule;

/**
 * 행사 생성. 상태는 생성 시 무조건 대기(P)로 고정하므로 입력받지 않는다.
 */
class EventStoreRequest extends ApiFormRequest
{
    use EventFeeFields;

    /**
     * 참가비·수수료(선택 입력)를 숫자로 정리한다.
     */
    protected function prepareForValidation(): void
    {
        $this->prepareFeeFields();
        // 앞뒤 공백만 다른 행사명은 같은 이름으로 본다.
        if (is_string($this->input('title'))) {
            $this->merge(['title' => trim($this->input('title'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge([
            // 행사명은 중복될 수 없다. (행사 선택·명단 불러오기 등에서 이름으로 구분한다)
            'title'               => ['required', 'string', 'max:255', Rule::unique('event_rounds', 'title')],
            'type'                => ['required', Rule::in([EventRound::TYPE_WINE, EventRound::TYPE_ONE])],
            'event_time'          => 'required|date',
            'table_count'         => 'required|integer|min:1|max:100',
            'review_gate_enabled' => 'nullable|boolean',
            'drink_enabled'       => 'nullable|boolean',
        ], $this->feeRules());
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge([
            'title.unique'         => '이미 같은 이름의 행사가 있습니다. 다른 행사명을 입력해 주세요.',
            'table_count.required' => '테이블 수를 1개 이상 입력해주세요.',
            'table_count.min'      => '테이블 수를 1개 이상 입력해주세요.',
            'table_count.max'      => '테이블 수는 최대 100개까지 입력할 수 있습니다.',
        ], $this->feeMessages());
    }
}
