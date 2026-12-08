<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\FirstServiceQueue;
use App\Models\Reservation;
use App\Models\WaitingGuest;
use App\Models\User;
use App\Services\ReceptionService;
use Illuminate\Http\RedirectResponse;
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

    public function serviceDesk(): Response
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

    public function tableConfiguration(): Response
    {
        return Inertia::render('TableConfiguration', [
            'table_states' => DiningTable::query()
                ->orderBy('table_number')
                ->get(['id', 'table_number', 'capacity']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'reservation_time' => ['required', 'date_format:H:i'],
            'people' => ['required', 'integer', 'min:1', 'max:100'],
            'table_id' => [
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

        Reservation::create([
            ...$validated,
            'reservation_date' => today(),
            'status' => 'Aguardando',
        ]);

        return to_route('reception')->with('success', 'Reserva cadastrada.');
    }

    public function destroy(Reservation $reservation): RedirectResponse
    {
        $reservation->delete();

        return to_route('reception')->with('success', 'Reserva removida.');
    }

    public function releaseTable(DiningTable $diningTable): RedirectResponse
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

        return to_route('reception')->with('success', 'Mesa liberada.');
    }

    public function transferTable(Request $request, DiningTable $diningTable): RedirectResponse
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

        return to_route('reception')->with('success', 'Cliente transferido de mesa.');
    }

    public function assumeFirstService(Request $request, FirstServiceQueue $firstServiceQueue): RedirectResponse
    {
        $validated = $request->validate([
            'exception_justification' => ['nullable', 'string', 'max:500'],
        ]);

        $this->receptionService->assumeFirstService(
            $firstServiceQueue,
            $request->user(),
            $validated['exception_justification'] ?? null,
        );

        return to_route('service-desk')->with('success', 'Atendimento assumido.');
    }

    public function completeFirstService(FirstServiceQueue $firstServiceQueue): RedirectResponse
    {
        $this->receptionService->completeFirstService($firstServiceQueue);

        return to_route('service-desk')->with('success', 'Atendimento concluído.');
    }

    public function assignFirstService(Request $request, FirstServiceQueue $firstServiceQueue): RedirectResponse
    {
        $validated = $request->validate([
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
        ]);

        DB::transaction(function () use ($firstServiceQueue, $validated): void {
            $attendance = FirstServiceQueue::query()->lockForUpdate()->findOrFail($firstServiceQueue->id);
            abort_unless($attendance->status === 'Em atendimento', 422, 'Somente atendimentos em andamento podem ser atribuídos.');
            $attendance->update(['assigned_to' => $validated['assigned_to']]);
        });

        return to_route('service-desk')->with('success', 'Atendimento atribuído.');
    }

    public function updateTableCapacity(Request $request, DiningTable $diningTable): RedirectResponse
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

        return to_route('tables.configuration')->with('success', 'Capacidade da mesa atualizada.');
    }

    public function storeWaitingGuest(Request $request): RedirectResponse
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

        WaitingGuest::create([
            ...$validated,
            'arrived_at' => now(),
            'status' => 'Aguardando',
        ]);

        return to_route('reception')->with('success', 'Cliente adicionado à fila.');
    }

    public function accommodateWaitingGuest(Request $request, WaitingGuest $waitingGuest): RedirectResponse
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

        return to_route('reception')->with('success', 'Cliente acomodado.');
    }

    public function accommodateReservation(Request $request, Reservation $reservation): RedirectResponse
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

        return to_route('reception')->with('success', 'Cliente acomodado.');
    }

    public function update(Request $request, Reservation $reservation): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'reservation_time' => ['required', 'date_format:H:i'],
            'people' => ['required', 'integer', 'min:1', 'max:100'],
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
