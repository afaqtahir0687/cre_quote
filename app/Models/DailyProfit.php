<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToShop;

class DailyProfit extends Model
{
    use BelongsToShop;

    protected $fillable = [
        'shop_id',
        'profit_date',
        'travel_income',
        'other_income',
        'total_expenses',
        'salary_expenses',
        'net_profit',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'profit_date' => 'date',
        'travel_income' => 'decimal:2',
        'other_income' => 'decimal:2',
        'total_expenses' => 'decimal:2',
        'salary_expenses' => 'decimal:2',
        'net_profit' => 'decimal:2',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function calculateNetProfit()
    {
        $this->net_profit = ($this->travel_income + $this->other_income) - ($this->total_expenses + $this->salary_expenses);
        $this->save();
    }
}
