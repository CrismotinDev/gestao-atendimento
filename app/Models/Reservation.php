<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $fillable = [
        'reservation_date',
        'reservation_time',
        'name',
        'phone',
        'people',
        'table_id',
        'observations',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'reservation_date' => 'date',
            'people' => 'integer',
        ];
    }
}
