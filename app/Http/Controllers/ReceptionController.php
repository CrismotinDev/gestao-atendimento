<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\Reservation;
use App\Models\WaitingGuest;
use App\Services\ReceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
                ->with(['cleanedBy:id,name', 'cleaningStartedBy:id,name'])
                ->orderBy('table_number')
                ->get([
                    'id', 'table_number', 'capacity', 'status', 'customer_left_at',
                    'cleaning_started_at', 'cleaned_at', 'cleaned_by',
                    'cleaning_started_by', 'cleaning_duration_seconds',
                ]),
            'first_service_queue' => fn () => FirstServiceQueue::query()
                ->where('status', 'Aguardando atendimento')
                ->latest('seated_at')
                ->get()
                ->unique('table_number')
                ->values(),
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
