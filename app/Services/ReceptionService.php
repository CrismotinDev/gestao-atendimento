<?php

namespace App\Services;

use App\Models\DiningTable;
use App\Models\FirstServiceQueue;
use App\Models\Reservation;
use App\Models\WaitingGuest;
use Illuminate\Support\Facades\DB;

class ReceptionService
{
    public function accommodateWaitingGuest(WaitingGuest $waitingGuest, int $tableNumber): void
    {
        DB::transaction(function () use ($waitingGuest, $tableNumber): void {
            Reservation::create([
                'name' => $waitingGuest->name,
                'phone' => $waitingGuest->phone,
                'reservation_date' => today(),
                'reservation_time' => now()->format('H:i'),
                'people' => $waitingGuest->people,
                'table_id' => $tableNumber,
                'status' => 'Chegou',
            ]);

            $this->occupyTable($tableNumber, $waitingGuest->people);
            $waitingGuest->update(['status' => 'Acomodado']);
        });
    }

    public function accommodateReservation(Reservation $reservation, int $tableNumber): void
    {
        DB::transaction(function () use ($reservation, $tableNumber): void {
            $previousTableNumber = $reservation->table_id;

            $reservation->update([
                'table_id' => $tableNumber,
                'status' => 'Chegou',
            ]);

            $this->occupyTable($tableNumber, $reservation->people);

            if ($previousTableNumber && $previousTableNumber !== $tableNumber) {
                DiningTable::query()
                    ->where('table_number', $previousTableNumber)
                    ->where('status', 'reservada')
                    ->update(['status' => 'livre']);
            }
        });
    }

    private function occupyTable(int $tableNumber, int $people): void
    {
        DiningTable::query()
            ->where('table_number', $tableNumber)
            ->update(['status' => 'ocupada']);

        FirstServiceQueue::create([
            'table_number' => $tableNumber,
            'people' => $people,
            'seated_at' => now(),
            'status' => 'Aguardando atendimento',
        ]);
    }
}
