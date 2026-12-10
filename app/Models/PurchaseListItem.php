<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class PurchaseListItem extends Model
{
    protected $fillable = [
        'purchase_list_id', 'product_name', 'quantity', 'unit', 'category', 'unit_price', 'notes',
        'status', 'purchased_by', 'purchased_at',
    ];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'unit_price' => 'decimal:2', 'purchased_at' => 'datetime'];
    }

    public function purchaseList(): BelongsTo
    {
        return $this->belongsTo(PurchaseList::class);
    }

    public function purchasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'purchased_by');
    }
}
