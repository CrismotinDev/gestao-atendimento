<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiningTable extends Model
{
    protected $fillable = [
        'table_number',
        'capacity',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'table_number' => 'integer',
            'capacity' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'table_number';
    }
}
