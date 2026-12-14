<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 운영 지출 1건. (특정 행사에 묶이지 않는 지출: 광고비 · 구독료 · 소모품 등)
 * 행사에 묶인 비용은 EventCost(event_costs) 에 둔다.
 *
 * @property int                        $id
 * @property \Illuminate\Support\Carbon $spent_on 지출일 (이 날짜의 달에 집계)
 * @property string                     $category 분류
 * @property string                     $name     항목명
 * @property int                        $amount   금액(원)
 * @property string|null                $memo     메모
 */
class FinanceExpense extends Model
{
    protected $table = 'finance_expenses';

    /** 지출 분류 (셀렉트 순서) */
    public const CATEGORIES = [
        '광고·홍보',
        '대관·장소',
        '물품·소모품',
        '구독·툴',
        '인건비',
        '세금·수수료',
        '기타',
    ];

    /** @var list<string> */
    protected $fillable = [
        'spent_on',
        'category',
        'name',
        'amount',
        'memo',
    ];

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
