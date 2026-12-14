<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 운영 지출 1건. (특정 행사에 묶이지 않는 지출: 광고비 · 구독료 · 소모품 등)
 * 행사에 묶인 비용은 EventCost(event_costs) 에 둔다.
 *
 * @property int                        $id
 * @property \Illuminate\Support\Carbon $spent_on 지출일 (이 날짜의 달에 집계)
 * @property string                     $type     방향 (TYPE_OUT 지출 - / TYPE_IN 수입 +)
 * @property string                     $category 분류
 * @property string                     $name     항목명
 * @property int                        $amount   금액(원)
 * @property string|null                $memo     메모
 */
class FinanceExpense extends Model
{
    protected $table = 'finance_expenses';

    public const TYPE_OUT = 'O'; // 지출 (-)
    public const TYPE_IN  = 'I'; // 수입 (+)

    /** 지출 분류 (셀렉트 순서 = 자주 쓰는 순. 첫 항목이 기본 선택. 값은 그대로 저장되므로 순서만 바꿔도 기존 데이터는 안전하다) */
    public const CATEGORIES = [
        '물품·소모품',
        '대관·장소',
        '광고·홍보',
        '구독·툴',
        '인건비',
        '세금·수수료',
        '기타',
    ];

    /** @var list<string> */
    protected $fillable = [
        'spent_on',
        'type',
        'category',
        'name',
        'amount',
        'memo',
    ];

    /**
     * 방향 선택지. (화면 +/- 토글 순서)
     *
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return [
            self::TYPE_OUT => '지출 (-)',
            self::TYPE_IN  => '수입 (+)',
        ];
    }

    /**
     * 수입(+)인지. 부호 판정은 여기 한 곳에서만 한다.
     */
    public function isIncome(): bool
    {
        return $this->type === self::TYPE_IN;
    }

    /**
     * 최종 순이익에 더할 금액. 수입은 +, 지출은 -.
     */
    public function signedAmount(): int
    {
        return $this->isIncome() ? $this->amount : -$this->amount;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'spent_on' => 'date',
            'amount'   => 'integer',
        ];
    }
}
