<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaitingGuest extends Model
{
    protected $fillable = ['name', 'phone', 'people', 'arrived_at', 'status'];

    protected function casts(): array
    {
        return [
            'arrived_at' => 'datetime',
            'people' => 'integer',
        ];
    }
}
