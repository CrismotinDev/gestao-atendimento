<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    private const TYPES = ['Aniversário', 'Confraternização', 'Casamento', 'Batizado', 'Evento empresarial', 'Evento familiar', 'Outros'];
    private const STATUSES = ['Solicitação recebida', 'Orçamento enviado', 'Em negociação', 'Aguardando sinal', 'Confirmado', 'Em realização', 'Finalizado', 'Cancelado', 'Não fechado'];
    private const SERVICE_MODES = ['À mesa', 'Buffet', 'Misto', 'A definir'];
    private const SPACE_MODES = ['Exclusivo', 'Compartilhado'];

    public function index(Request $request): Response
    {
        $events = Event::query()
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = $request->string('search')->toString();
                $query->where(fn ($nested) => $nested->where('name', 'ilike', "%{$term}%")->orWhere('client_name', 'ilike', "%{$term}%"));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('event_type'), fn ($query) => $query->where('event_type', $request->string('event_type')->toString()))
            ->orderBy('event_date')
            ->orderBy('start_time')
            ->get();

        $active = $events->whereNotIn('status', ['Cancelado', 'Não fechado']);
        $confirmed = $events->whereIn('status', ['Confirmado', 'Em realização', 'Finalizado']);
        $negotiation = $events->whereIn('status', ['Solicitação recebida', 'Orçamento enviado', 'Em negociação']);
        $awaitingDeposit = $events->where('status', 'Aguardando sinal');

        return Inertia::render('Events', [
            'events' => $events->map(fn (Event $event): array => $this->serialize($event))->values()->all(),
            'indicators' => [
                'confirmed' => $confirmed->count(),
                'negotiation' => $negotiation->count(),
                'awaiting_deposit' => $awaitingDeposit->count(),
                'contracted' => (float) $active->sum('contracted_amount'),
                'received' => (float) $active->sum('received_amount'),
                'balance' => (float) $active->sum(fn (Event $event): float => (float) ($event->contracted_amount ?? 0) - (float) $event->received_amount),
            ],
            'types' => self::TYPES,
            'statuses' => self::STATUSES,
            'service_modes' => self::SERVICE_MODES,
            'space_modes' => self::SPACE_MODES,
            'filters' => $request->only(['search', 'status', 'event_type']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Event::create([...$this->validateEvent($request), 'created_by' => $request->user()->id]);

        return back()->with('success', 'Evento cadastrado com sucesso.');
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $event->update($this->validateEvent($request));

        return back()->with('success', 'Evento atualizado.');
    }

    public function contract(Event $event)
    {
        return Pdf::loadView('events.contract', ['event' => $event])
            ->setPaper('a4')
            ->download('contrato-' . $event->id . '.pdf');
    }

    private function validateEvent(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'event_type' => ['required', Rule::in(self::TYPES)],
            'client_name' => ['required', 'string', 'max:160'],
            'tenant_cpf' => ['nullable', 'string', 'max:20'],
            'contact_name' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:160'],
            'event_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'adults_expected' => ['required', 'integer', 'min:0'],
            'children_expected' => ['required', 'integer', 'min:0'],
            'guests_final' => ['nullable', 'integer', 'min:0'],
            'confirmation_deadline' => ['nullable', 'date'],
            'service_mode' => ['nullable', Rule::in(self::SERVICE_MODES)],
            'space_mode' => ['nullable', Rule::in(self::SPACE_MODES)],
            'status' => ['required', Rule::in(self::STATUSES)],
            'return_date' => ['nullable', 'date'],
            'contracted_amount' => ['nullable', 'numeric', 'min:0'],
            'price_per_person' => ['nullable', 'numeric', 'min:0'],
            'minimum_guests' => ['nullable', 'integer', 'min:0'],
            'menu_description' => ['nullable', 'string', 'max:5000'],
            'payment_method' => ['nullable', 'string', 'max:120'],
            'beverage_mode' => ['nullable', 'string', 'max:120'],
            'cork_fee' => ['nullable', 'numeric', 'min:0'],
            'additional_hour_fee' => ['nullable', 'numeric', 'min:0'],
            'generator_fee' => ['nullable', 'numeric', 'min:0'],
            'contract_city' => ['nullable', 'string', 'max:100'],
            'contract_date' => ['nullable', 'date'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'received_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if (($data['price_per_person'] ?? null) !== null) {
            $price = (float) $data['price_per_person'];
            $data['contracted_amount'] = ((int) $data['adults_expected'] * $price)
                + ((int) $data['children_expected'] * $price * 0.5);
        }

        return $data;
    }

    private function serialize(Event $event): array
    {
        return [
            'id' => $event->id,
            'name' => $event->name,
            'event_type' => $event->event_type,
            'client_name' => $event->client_name,
            'tenant_cpf' => $event->tenant_cpf,
            'contact_name' => $event->contact_name,
            'phone' => $event->phone,
            'email' => $event->email,
            'event_date' => $event->event_date?->format('Y-m-d'),
            'start_time' => $event->start_time ? substr((string) $event->start_time, 0, 5) : null,
            'end_time' => $event->end_time ? substr((string) $event->end_time, 0, 5) : null,
            'adults_expected' => $event->adults_expected,
            'children_expected' => $event->children_expected,
            'guests_final' => $event->guests_final,
            'confirmation_deadline' => $event->confirmation_deadline?->format('Y-m-d'),
            'service_mode' => $event->service_mode,
            'space_mode' => $event->space_mode,
            'status' => $event->status,
            'return_date' => $event->return_date?->format('Y-m-d'),
            'contracted_amount' => $event->contracted_amount !== null ? (float) $event->contracted_amount : null,
            'price_per_person' => $event->price_per_person !== null ? (float) $event->price_per_person : null,
            'minimum_guests' => $event->minimum_guests,
            'menu_description' => $event->menu_description,
            'payment_method' => $event->payment_method,
            'beverage_mode' => $event->beverage_mode,
            'cork_fee' => $event->cork_fee !== null ? (float) $event->cork_fee : null,
            'additional_hour_fee' => $event->additional_hour_fee !== null ? (float) $event->additional_hour_fee : null,
            'generator_fee' => $event->generator_fee !== null ? (float) $event->generator_fee : null,
            'contract_city' => $event->contract_city,
            'contract_date' => $event->contract_date?->format('Y-m-d'),
            'deposit_amount' => (float) $event->deposit_amount,
            'received_amount' => (float) $event->received_amount,
            'notes' => $event->notes,
        ];
    }
}
