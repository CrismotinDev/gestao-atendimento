<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = [
        'name', 'event_type', 'client_name', 'tenant_cpf', 'contact_name', 'phone', 'email', 'event_date',
        'start_time', 'end_time', 'adults_expected', 'children_expected', 'guests_final',
        'confirmation_deadline', 'service_mode', 'space_mode', 'status', 'return_date',
        'contracted_amount', 'price_per_person', 'minimum_guests', 'menu_description', 'payment_method',
        'beverage_mode', 'cork_fee', 'additional_hour_fee', 'generator_fee', 'contract_city', 'contract_date',
        'deposit_amount', 'received_amount', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'confirmation_deadline' => 'date',
            'return_date' => 'date',
            'adults_expected' => 'integer',
            'children_expected' => 'integer',
            'guests_final' => 'integer',
            'minimum_guests' => 'integer',
            'contracted_amount' => 'decimal:2',
            'price_per_person' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'received_amount' => 'decimal:2',
            'cork_fee' => 'decimal:2',
            'additional_hour_fee' => 'decimal:2',
            'generator_fee' => 'decimal:2',
            'contract_date' => 'date',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
