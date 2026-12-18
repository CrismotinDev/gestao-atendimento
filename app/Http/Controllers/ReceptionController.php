<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\FirstServiceQueue;
use App\Models\Reservation;
use App\Models\WaitingGuest;
use App\Models\User;
use App\Services\ReceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReceptionController extends Controller
{
    public function __construct(private readonly ReceptionService $receptionService) {}

    public function index(): Response
    {
        return Inertia::render('Reception', [
            'reservations' => fn () => Reservation::query()
                ->whereDate('reservation_date', today())
                ->whereIn('status', ['Aguardando', 'Confirmada', 'Chegou'])
                ->orderBy('reservation_time')
                ->get(),
            'waiting_queue' => fn () => WaitingGuest::query()
                ->where('status', 'Aguardando')
                ->orderBy('arrived_at')
                ->get(),
            'table_states' => fn () => DiningTable::query()
                ->orderBy('table_number')
                ->get([
                    'id', 'table_number', 'capacity', 'status',
                ]),
            'first_service_queue' => fn () => FirstServiceQueue::query()
                ->where('status', 'Aguardando atendimento')
                ->whereExists(function ($query): void {
                    $query
                        ->selectRaw('1')
                        ->from('dining_tables')
                        ->whereColumn(
                            'dining_tables.table_number',
                            'first_service_queue.table_number',
                        )
                        ->whereNotIn('dining_tables.status', ['livre', 'reservada']);
                })
                ->orderBy('seated_at')
                ->get()
                ->unique('table_number')
                ->values(),
        ]);
    }

    public function dashboard(): Response
    {
        $todayQueue = FirstServiceQueue::query()
            ->whereDate('seated_at', today())
            ->get(['people', 'seated_at', 'started_at', 'completed_at', 'status', 'table_number']);
        $completed = $todayQueue->where('status', 'Concluído');

        $durationsToStart = $todayQueue
            ->filter(fn (FirstServiceQueue $item): bool => $item->seated_at !== null && $item->started_at !== null)
            ->map(fn (FirstServiceQueue $item): int => $item->seated_at->diffInSeconds($item->started_at));

        $hourlyMovement = $todayQueue
            ->filter(fn (FirstServiceQueue $item): bool => $item->seated_at !== null)
            ->groupBy(function (FirstServiceQueue $item): string {
                $minutes = $item->seated_at->minute < 30 ? '00' : '30';

                return $item->seated_at->format('H:'.$minutes);
            })
            ->map(fn ($items): int => $items->sum('people'));

        $reservationSlots = Reservation::query()
            ->whereDate('reservation_date', today())
            ->whereIn('status', ['Aguardando', 'Confirmada'])
            ->get(['reservation_time', 'people'])
            ->groupBy(fn (Reservation $reservation): string => substr((string) $reservation->reservation_time, 0, 2).':'.(substr((string) $reservation->reservation_time, 3, 2) < 30 ? '00' : '30'))
            ->map(fn ($items): int => $items->sum('people'));

        $slots = collect(range(0, 6))->map(function (int $index) use ($hourlyMovement, $reservationSlots): array {
            $minutes = $index * 30;
            $hour = 11 + intdiv($minutes, 60);
            $minute = $minutes % 60;
            $label = sprintf('%02d:%02d', $hour, $minute);

            return [
                'label' => $label,
                'attended' => $hourlyMovement->get($label, 0),
                'arrivals' => $reservationSlots->get($label, 0),
            ];
        });

        $waitingQueue = $todayQueue->where('status', 'Aguardando atendimento');
        $occupiedTables = DiningTable::query()->whereIn('status', ['ocupada', 'aguardando-atendimento'])->count();
        $reservedTables = DiningTable::query()->where('status', 'reservada')->count();
        $upcoming = Reservation::query()
            ->whereDate('reservation_date', today())
            ->whereIn('status', ['Aguardando', 'Confirmada'])
            ->where('reservation_time', '>=', now()->format('H:i:s'))
            ->orderBy('reservation_time')
            ->get(['reservation_time', 'people'])
            ->take(4)
            ->map(fn (Reservation $reservation): array => [
                'time' => substr((string) $reservation->reservation_time, 0, 5),
                'people' => $reservation->people,
            ])
            ->values();

        $longestWait = $waitingQueue
            ->filter(fn (FirstServiceQueue $item): bool => $item->seated_at !== null)
            ->map(fn (FirstServiceQueue $item): int => intdiv(max(0, $item->seated_at->diffInSeconds(now())), 60))
            ->max() ?: 0;

        return Inertia::render('Dashboard', [
            'indicators' => [
                'people_in_salon' => (int) $todayQueue->whereIn('status', ['Aguardando atendimento', 'Em atendimento'])->sum('people'),
                'people_to_arrive' => (int) Reservation::query()->whereDate('reservation_date', today())->whereIn('status', ['Aguardando', 'Confirmada'])->sum('people'),
                'people_waiting' => (int) WaitingGuest::query()->where('status', 'Aguardando')->sum('people'),
                'average_order_time' => $durationsToStart->isEmpty() ? null : (int) round($durationsToStart->average()),
                'waiting' => FirstServiceQueue::query()->where('status', 'Aguardando atendimento')->count(),
                'in_service' => FirstServiceQueue::query()->where('status', 'Em atendimento')->count(),
            ],
            'hourly_movement' => $slots,
            'occupancy' => [
                'occupied' => $occupiedTables,
                'reserved' => $reservedTables,
                'available' => max(0, DiningTable::query()->count() - $occupiedTables - $reservedTables),
                'total' => DiningTable::query()->count(),
            ],
            'situation' => [
                'waiting_tables' => $waitingQueue->count(),
                'in_service' => $todayQueue->where('status', 'Em atendimento')->count(),
                'average_order_time' => $durationsToStart->isEmpty() ? null : (int) round($durationsToStart->average()),
                'longest_wait' => $longestWait,
            ],
            'upcoming' => $upcoming,
        ]);
    }

    public function receptionData(): JsonResponse
    {
        return response()->json([
            'reservations' => Reservation::query()
                ->whereDate('reservation_date', today())
                ->whereIn('status', ['Aguardando', 'Confirmada', 'Chegou'])
                ->orderBy('reservation_time')
                ->get(),
            'waiting_queue' => WaitingGuest::query()
                ->where('status', 'Aguardando')
                ->orderBy('arrived_at')
                ->get(),
            'table_states' => DiningTable::query()
                ->orderBy('table_number')
                ->get(['id', 'table_number', 'capacity', 'status']),
            'first_service_queue' => FirstServiceQueue::query()
                ->where('status', 'Aguardando atendimento')
                ->orderBy('seated_at')
                ->get(['id', 'table_number', 'people', 'seated_at', 'status']),
        ]);
    }

    public function serviceDesk(Request $request): Response
    {
        if ($request->boolean('tv') && ! $request->user()->hasPermission('tv.view')) {
            return redirect()->route('access.home');
        }

        $formatAttendance = static fn (FirstServiceQueue $attendance): array => [
            'id' => $attendance->id,
            'table' => $attendance->table_number,
            'people' => $attendance->people,
            'seated_at' => $attendance->seated_at?->toIso8601String(),
            'status' => $attendance->status,
            'assigned_to' => $attendance->assigned_to,
            'assigned_name' => $attendance->assignedUser?->name,
            'started_at' => $attendance->started_at?->toIso8601String(),
        ];

        return Inertia::render('ServiceDesk', [
            'waiting' => FirstServiceQueue::query()
                ->where('status', 'Aguardando atendimento')
                ->orderBy('seated_at')
                ->orderBy('id')
                ->get()
                ->map($formatAttendance)
                ->values(),
            'in_service' => FirstServiceQueue::query()
                ->with('assignedUser:id,name')
                ->where('status', 'Em atendimento')
                ->orderBy('started_at')
                ->get()
                ->map($formatAttendance)
                ->values(),
            'indicators' => [
                'waiting' => FirstServiceQueue::query()->where('status', 'Aguardando atendimento')->count(),
                'in_service' => FirstServiceQueue::query()->where('status', 'Em atendimento')->count(),
                'completed' => FirstServiceQueue::query()
                    ->where('status', 'Concluído')
                    ->whereDate('completed_at', today())
                    ->count(),
            ],
            'staff' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function serviceDeskData(): \Illuminate\Http\JsonResponse
    {
        $formatAttendance = static fn (FirstServiceQueue $attendance): array => [
            'id' => $attendance->id,
            'table' => $attendance->table_number,
            'people' => $attendance->people,
            'seated_at' => $attendance->seated_at?->toIso8601String(),
            'status' => $attendance->status,
            'assigned_to' => $attendance->assigned_to,
            'assigned_name' => $attendance->assignedUser?->name,
            'started_at' => $attendance->started_at?->toIso8601String(),
        ];

        return response()->json([
            'waiting' => FirstServiceQueue::query()
                ->where('status', 'Aguardando atendimento')
                ->orderBy('seated_at')
                ->orderBy('id')
                ->get()
                ->map($formatAttendance)
                ->values(),
            'in_service' => FirstServiceQueue::query()
                ->with('assignedUser:id,name')
                ->where('status', 'Em atendimento')
                ->orderBy('started_at')
                ->get()
                ->map($formatAttendance)
                ->values(),
            'indicators' => [
                'waiting' => FirstServiceQueue::query()->where('status', 'Aguardando atendimento')->count(),
                'in_service' => FirstServiceQueue::query()->where('status', 'Em atendimento')->count(),
                'completed' => FirstServiceQueue::query()
                    ->where('status', 'ConcluÃ­do')
                    ->whereDate('completed_at', today())
                    ->count(),
            ],
        ]);
    }

    public function tableConfiguration(): Response
    {
        return Inertia::render('TableConfiguration', [
            'table_states' => DiningTable::query()
                ->orderBy('table_number')
                ->get(['id', 'table_number', 'capacity']),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'reservation_time' => ['required', 'date_format:H:i'],
            'people' => ['required', 'integer', 'min:1', 'max:100'],
            'observations' => ['nullable', 'string', 'max:500'],
            'arrive_now' => ['sometimes', 'boolean'],
            'table_id' => [
                'required_if:arrive_now,1',
                'nullable',
                'integer',
                'min:1',
                'max:50',
                Rule::unique('reservations', 'table_id')->where(
                    fn ($query) => $query
                        ->whereDate('reservation_date', today())
                        ->where('status', '!=', 'Chegou'),
                ),
            ],
        ], $this->validationMessages());

        $reservation = DB::transaction(function () use ($validated): Reservation {
            $arriveNow = (bool) ($validated['arrive_now'] ?? false);
            $tableNumber = $validated['table_id'] ?? null;

            $reservation = Reservation::create([
                ...$validated,
                'reservation_date' => today(),
                'status' => $arriveNow ? 'Chegou' : 'Aguardando',
            ]);

            if ($tableNumber && !$arriveNow) {
                $table = DiningTable::query()
                    ->lockForUpdate()
                    ->where('table_number', $tableNumber)
                    ->firstOrFail();

                abort_unless($table->status === 'livre', 422, 'A mesa escolhida nÃ£o estÃ¡ livre.');
                $table->update(['status' => 'reservada']);
            }

            if ($arriveNow) {
                $this->receptionService->accommodateReservation($reservation, (int) $tableNumber);
            }

            return $reservation;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'reservation' => $reservation->fresh(),
            ], 201);
        }

        return to_route('reception')->with(
            'success',
            $reservation->status === 'Chegou'
                ? 'Cliente acomodado e atendimento solicitado.'
                : 'Reserva cadastrada.',
        );
    }

    public function destroy(Request $request, Reservation $reservation): RedirectResponse|JsonResponse
    {
        $reservationId = $reservation->id;
        $reservation->delete();

        if ($request->expectsJson()) {
            return response()->json(['reservation_id' => $reservationId]);
        }

        return to_route('reception')->with('success', 'Reserva removida.');
    }

    public function releaseTable(Request $request, DiningTable $diningTable): RedirectResponse|JsonResponse
    {
        abort_unless(
            in_array($diningTable->status, ['ocupada', 'aguardando-atendimento', 'limpeza', 'livre'], true),
            422,
            'Apenas mesas ocupadas podem ser liberadas.',
        );

        DB::transaction(function () use ($diningTable): void {
            $diningTable->update(['status' => 'livre']);

            FirstServiceQueue::query()
                ->where('table_number', $diningTable->table_number)
                ->whereIn('status', ['Aguardando atendimento', 'Em atendimento'])
                ->update([
                    'status' => 'Cancelado',
                    'cancelled_at' => now(),
                    'cancellation_reason' => 'Ocupação da mesa encerrada.',
                ]);

            Reservation::query()
                ->whereDate('reservation_date', today())
                ->where('table_id', $diningTable->table_number)
                ->where('status', 'Chegou')
                ->update(['table_id' => null]);
        });

        if ($request->expectsJson()) {
            return response()->json(['table_number' => $diningTable->table_number, 'status' => 'livre']);
        }

        return to_route('reception')->with('success', 'Mesa liberada.');
    }

    public function closeEvent(Request $request): RedirectResponse
    {
        $request->validate([
            'confirmation' => ['required', 'in:ENCERRAR EVENTO,PODE ENCERRAR'],
        ], [
            'confirmation.in' => 'Digite ENCERRAR EVENTO ou PODE ENCERRAR para confirmar.',
        ]);

        $this->receptionService->closeEvent();

        return to_route('reception')->with('success', 'Evento encerrado. Mesas e atendimentos foram finalizados.');
    }

    public function transferTable(Request $request, DiningTable $diningTable): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'target_table_id' => ['required', 'integer', 'min:1', 'max:50'],
        ], [
            'target_table_id.required' => 'Selecione a mesa de destino.',
        ]);

        $this->receptionService->transferOccupiedTable(
            $diningTable,
            (int) $validated['target_table_id'],
        );

        if ($request->expectsJson()) {
            return response()->json([
                'source_table' => $diningTable->table_number,
                'target_table' => (int) $validated['target_table_id'],
            ]);
        }

        return to_route('reception')->with('success', 'Cliente transferido de mesa.');
    }

    public function assumeFirstService(Request $request, FirstServiceQueue $firstServiceQueue): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'exception_justification' => ['nullable', 'string', 'max:500'],
        ]);

        $this->receptionService->assumeFirstService(
            $firstServiceQueue,
            $request->user(),
            $validated['exception_justification'] ?? null,
        );

        if ($request->expectsJson()) {
            return response()->json(['attendance' => $firstServiceQueue->fresh()]);
        }

        return to_route('service-desk')->with('success', 'Atendimento assumido.');
    }

    public function completeFirstService(Request $request, FirstServiceQueue $firstServiceQueue): RedirectResponse|JsonResponse
    {
        $this->receptionService->completeFirstService($firstServiceQueue);

        if ($request->expectsJson()) {
            return response()->json(['attendance' => $firstServiceQueue->fresh()]);
        }

        return to_route('service-desk')->with('success', 'Atendimento concluído.');
    }

    public function assignFirstService(Request $request, FirstServiceQueue $firstServiceQueue): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
        ]);

        DB::transaction(function () use ($firstServiceQueue, $validated): void {
            $attendance = FirstServiceQueue::query()->lockForUpdate()->findOrFail($firstServiceQueue->id);
            abort_unless($attendance->status === 'Em atendimento', 422, 'Somente atendimentos em andamento podem ser atribuídos.');
            $attendance->update(['assigned_to' => $validated['assigned_to']]);
        });

        if ($request->expectsJson()) {
            return response()->json(['attendance' => $firstServiceQueue->fresh()]);
        }

        return to_route('service-desk')->with('success', 'Atendimento atribuído.');
    }

    public function updateTableCapacity(Request $request, DiningTable $diningTable): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
        ], [
            'capacity.required' => 'Informe a quantidade de lugares.',
            'capacity.integer' => 'A quantidade de lugares deve ser um número inteiro.',
            'capacity.min' => 'A mesa deve ter pelo menos 1 lugar.',
            'capacity.max' => 'A mesa pode ter no máximo 100 lugares.',
        ]);

        $diningTable->update(['capacity' => $validated['capacity']]);

        if ($request->expectsJson()) {
            return response()->json(['table_number' => $diningTable->table_number, 'capacity' => $diningTable->capacity]);
        }

        return to_route('tables.configuration')->with('success', 'Capacidade da mesa atualizada.');
    }

    public function storeWaitingGuest(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'people' => ['required', 'integer', 'min:1', 'max:100'],
        ], [
            'name.required' => 'Informe o nome do cliente.',
            'phone.max' => 'O telefone não pode ter mais de 30 caracteres.',
            'people.required' => 'Informe a quantidade de pessoas.',
            'people.integer' => 'A quantidade de pessoas deve ser um número inteiro.',
            'people.min' => 'A fila deve ter pelo menos uma pessoa.',
            'people.max' => 'A fila pode ter no máximo 100 pessoas.',
        ]);

        $waitingGuest = WaitingGuest::create([
            ...$validated,
            'arrived_at' => now(),
            'status' => 'Aguardando',
        ]);

        if ($request->expectsJson()) {
            return response()->json(['waiting_guest' => $waitingGuest], 201);
        }

        return to_route('reception')->with('success', 'Cliente adicionado à fila.');
    }

    public function accommodateWaitingGuest(Request $request, WaitingGuest $waitingGuest): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'table_id' => [
                'required',
                'integer',
                'min:1',
                'max:50',
                Rule::unique('reservations', 'table_id')->where(
                    fn ($query) => $query
                        ->whereDate('reservation_date', today())
                        ->where('status', '!=', 'Chegou'),
                ),
            ],
        ], [
            'table_id.required' => 'Selecione uma mesa livre.',
            'table_id.unique' => 'Esta mesa não está mais livre.',
        ]);

        $this->receptionService->accommodateWaitingGuest(
            $waitingGuest,
            (int) $validated['table_id'],
        );

        if ($request->expectsJson()) {
            return response()->json(['table_number' => (int) $validated['table_id'], 'status' => 'aguardando-atendimento']);
        }

        return to_route('reception')->with('success', 'Cliente acomodado.');
    }

    public function destroyWaitingGuest(Request $request, WaitingGuest $waitingGuest): RedirectResponse|JsonResponse
    {
        abort_unless($waitingGuest->status === 'Aguardando', 422, 'Este cliente não está mais aguardando na fila.');

        $waitingGuest->delete();

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return to_route('reception')->with('success', 'Cliente removido da fila.');
    }

    public function accommodateReservation(Request $request, Reservation $reservation): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'table_id' => [
                'required',
                'integer',
                'min:1',
                'max:50',
                Rule::unique('reservations', 'table_id')
                    ->ignore($reservation->id)
                    ->where(
                        fn ($query) => $query
                            ->whereDate('reservation_date', today())
                            ->where('status', '!=', 'Chegou'),
                    ),
            ],
        ], [
            'table_id.required' => 'Selecione uma mesa livre.',
            'table_id.unique' => 'Esta mesa não está mais livre.',
        ]);

        $this->receptionService->accommodateReservation(
            $reservation,
            (int) $validated['table_id'],
        );

        if ($request->expectsJson()) {
            return response()->json([
                'reservation' => $reservation->fresh(),
                'table_number' => (int) $validated['table_id'],
                'status' => 'aguardando-atendimento',
            ]);
        }

        return to_route('reception')->with('success', 'Cliente acomodado.');
    }

    public function update(Request $request, Reservation $reservation): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'reservation_time' => ['required', 'date_format:H:i'],
            'people' => ['required', 'integer', 'min:1', 'max:100'],
            'observations' => ['nullable', 'string', 'max:500'],
            'table_id' => [
                'nullable',
                'integer',
                'min:1',
                'max:50',
                Rule::unique('reservations', 'table_id')
                    ->ignore($reservation->id)
                    ->where(
                        fn ($query) => $query
                            ->whereDate('reservation_date', today())
                            ->where('status', '!=', 'Chegou'),
                    ),
            ],
        ], $this->validationMessages());

        $reservation->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'reservation' => $reservation->fresh(),
            ]);
        }

        return to_route('reception')->with('success', 'Reserva atualizada.');
    }

    private function validationMessages(): array
    {
        return [
            'name.required' => 'Informe o nome do cliente.',
            'name.string' => 'O nome do cliente deve ser um texto.',
            'name.max' => 'O nome do cliente não pode ter mais de 120 caracteres.',
            'phone.string' => 'O telefone deve ser um texto.',
            'phone.max' => 'O telefone não pode ter mais de 30 caracteres.',
            'reservation_time.required' => 'Informe o horário da reserva.',
            'reservation_time.date_format' => 'Informe o horário no formato HH:MM.',
            'people.required' => 'Informe a quantidade de pessoas.',
            'people.integer' => 'A quantidade de pessoas deve ser um número inteiro.',
            'people.min' => 'A reserva deve ter pelo menos uma pessoa.',
            'people.max' => 'A reserva pode ter no máximo 100 pessoas.',
            'table_id.integer' => 'A mesa selecionada é inválida.',
            'table_id.min' => 'A mesa selecionada é inválida.',
            'table_id.max' => 'A mesa selecionada é inválida.',
            'table_id.unique' => 'Esta mesa já está reservada para este dia.',
        ];
    }
}
