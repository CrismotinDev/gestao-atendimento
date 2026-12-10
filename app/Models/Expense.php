<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = [
        'category_id', 'description', 'expense_type', 'amount', 'expense_date', 'due_date',
        'paid_at', 'event', 'supplier', 'payment_method', 'status', 'include_in_totals', 'notes', 'receipt_path',
        'created_by', 'paid_by', 'cancelled_by', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expense_date' => 'date',
            'due_date' => 'date',
            'paid_at' => 'date',
            'cancelled_at' => 'datetime',
            'include_in_totals' => 'boolean',
        ];
    }

    public function category(): BelongsTo { return $this->belongsTo(ExpenseCategory::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function paidBy(): BelongsTo { return $this->belongsTo(User::class, 'paid_by'); }
}
