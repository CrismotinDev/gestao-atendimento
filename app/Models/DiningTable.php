<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiningTable extends Model
{
    protected $fillable = [
        'table_number',
        'capacity',
        'status',
        'customer_left_at',
        'cleaning_started_at',
        'cleaned_at',
        'cleaned_by',
        'cleaning_started_by',
        'cleaning_duration_seconds',
    ];

    protected function casts(): array
    {
        return [
            'table_number' => 'integer',
            'capacity' => 'integer',
            'customer_left_at' => 'datetime',
            'cleaning_started_at' => 'datetime',
            'cleaned_at' => 'datetime',
            'cleaning_duration_seconds' => 'integer',
        ];
    }

    public function cleanedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cleaned_by');
    }

    public function cleaningStartedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cleaning_started_by');
    }
}
