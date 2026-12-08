<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FirstServiceQueue extends Model
{
    protected $table = 'first_service_queue';

    protected $fillable = ['table_number', 'people', 'seated_at', 'status'];

    protected function casts(): array
    {
        return [
            'table_number' => 'integer',
            'people' => 'integer',
            'seated_at' => 'datetime',
        ];
    }
}
