<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class PurchaseList extends Model
{
    protected $fillable = [
        'created_by', 'name', 'planned_date', 'event', 'notes', 'status', 'completed_at', 'completed_by',
    ];

    protected function casts(): array
    {
        return ['planned_date' => 'date', 'completed_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseListItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}
