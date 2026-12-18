<?php

namespace App\Services;

use App\Models\DiningTable;
use App\Models\FirstServiceQueue;
use App\Models\Reservation;
use App\Models\WaitingGuest;
use App\Models\User;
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

    public function transferOccupiedTable(DiningTable $sourceTable, int $targetTableNumber): void
    {
        DB::transaction(function () use ($sourceTable, $targetTableNumber): void {
            $sourceTable = DiningTable::query()->lockForUpdate()->findOrFail($sourceTable->id);
            $targetTable = DiningTable::query()
                ->where('table_number', $targetTableNumber)
                ->lockForUpdate()
                ->firstOrFail();

            $isReservation = $sourceTable->status === 'reservada';

            abort_unless(
                in_array($sourceTable->status, ['reservada', 'ocupada', 'aguardando-atendimento', 'limpeza'], true),
                422,
                'Esta mesa não pode ser transferida no momento.',
            );
            abort_unless($targetTable->status === 'livre', 422, 'A mesa escolhida não está livre.');

            $queue = FirstServiceQueue::query()
                ->where('table_number', $sourceTable->table_number)
                ->whereIn('status', ['Aguardando atendimento', 'Em atendimento'])
                ->latest('seated_at')
                ->lockForUpdate()
                ->first();
            $reservation = Reservation::query()
                ->whereDate('reservation_date', today())
                ->where('table_id', $sourceTable->table_number)
                ->whereIn('status', ['Aguardando', 'Confirmada', 'Chegou'])
                ->lockForUpdate()
                ->first();
            $sourceTable->update(['status' => 'livre']);
            $targetTable->update([
                'status' => $isReservation
                    ? 'reservada'
                    : ($queue?->status === 'Em atendimento' ? 'ocupada' : 'aguardando-atendimento'),
            ]);
            $queue?->update(['table_number' => $targetTable->table_number]);
            $reservation?->update(['table_id' => $targetTable->table_number]);
        });
    }

    private function occupyTable(int $tableNumber, int $people): void
    {
        $table = DiningTable::query()
            ->lockForUpdate()
            ->where('table_number', $tableNumber)
            ->firstOrFail();

        $table->update(['status' => 'aguardando-atendimento']);

        $activeAttendance = FirstServiceQueue::query()
            ->where('table_number', $tableNumber)
            ->whereIn('status', ['Aguardando atendimento', 'Em atendimento'])
            ->lockForUpdate()
            ->exists();

        if ($activeAttendance) return;

        FirstServiceQueue::create([
            'table_number' => $tableNumber,
            'people' => $people,
            'seated_at' => now(),
            'status' => 'Aguardando atendimento',
        ]);
    }

    public function assumeFirstService(
        FirstServiceQueue $attendance,
        User $user,
        ?string $exceptionJustification = null,
    ): void {
        DB::transaction(function () use ($attendance, $user, $exceptionJustification): void {
            $lockedAttendance = FirstServiceQueue::query()
                ->lockForUpdate()
                ->findOrFail($attendance->id);

            abort_unless(
                $lockedAttendance->status === 'Aguardando atendimento',
                422,
                'Este atendimento já foi assumido ou encerrado.',
            );

            $firstWaiting = FirstServiceQueue::query()
                ->where('status', 'Aguardando atendimento')
                ->orderBy('seated_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();
            $isFirst = $firstWaiting?->id === $lockedAttendance->id;

            abort_unless(
                $isFirst || filled($exceptionJustification),
                422,
                'Somente a primeira mesa pode ser assumida sem justificativa.',
            );

            $lockedAttendance->update([
                'status' => 'Em atendimento',
                'assigned_to' => $user->id,
                'started_at' => now(),
                'exception_justification' => $isFirst ? null : $exceptionJustification,
            ]);

            DiningTable::query()
                ->where('table_number', $lockedAttendance->table_number)
                ->lockForUpdate()
                ->update(['status' => 'ocupada']);
        });
    }

    public function completeFirstService(FirstServiceQueue $attendance): void
    {
        DB::transaction(function () use ($attendance): void {
            $lockedAttendance = FirstServiceQueue::query()
                ->lockForUpdate()
                ->findOrFail($attendance->id);

            abort_unless(
                $lockedAttendance->status === 'Em atendimento',
                422,
                'Somente atendimentos em andamento podem ser concluídos.',
            );

            $lockedAttendance->update([
                'status' => 'Concluído',
                'completed_at' => now(),
            ]);
        });
    }

    public function closeEvent(): void
    {
        DB::transaction(function (): void {
            $now = now();

            FirstServiceQueue::query()
                ->where('status', 'Aguardando atendimento')
                ->update([
                    'status' => 'Cancelado',
                    'cancelled_at' => $now,
                    'cancellation_reason' => 'Evento encerrado manualmente.',
                ]);

            FirstServiceQueue::query()
                ->where('status', 'Em atendimento')
                ->update([
                    'status' => 'ConcluÃ­do',
                    'completed_at' => $now,
                ]);

            DiningTable::query()
                ->whereIn('status', ['reservada', 'aguardando-atendimento', 'ocupada', 'limpeza'])
                ->update(['status' => 'livre']);

            Reservation::query()
                ->whereDate('reservation_date', today())
                ->whereIn('status', ['Aguardando', 'Confirmada', 'Chegou'])
                ->update([
                    'status' => 'Encerrada',
                    'table_id' => null,
                ]);

            WaitingGuest::query()
                ->where('status', 'Aguardando')
                ->update(['status' => 'Encerrado']);
        });
    }
}
