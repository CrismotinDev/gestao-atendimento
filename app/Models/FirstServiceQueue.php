<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class FirstServiceQueue extends Model
{
    protected $table = 'first_service_queue';

    protected $fillable = [
        'table_number',
        'people',
        'seated_at',
        'status',
        'assigned_to',
        'started_at',
        'completed_at',
        'cancelled_at',
        'exception_justification',
        'cancellation_reason',
    ];

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    protected function casts(): array
    {
        return [
            'table_number' => 'integer',
            'people' => 'integer',
            'seated_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
}
