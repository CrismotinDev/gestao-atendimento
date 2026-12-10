<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $fillable = [
        'full_name', 'phone', 'primary_role', 'additional_roles', 'daily_rate',
        'pix_key_type', 'pix_key', 'notes', 'active', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'additional_roles' => 'array',
            'daily_rate' => 'decimal:2',
            'active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
