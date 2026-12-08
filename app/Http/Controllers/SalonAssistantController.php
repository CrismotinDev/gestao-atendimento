<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SalonAssistantController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('SalonAssistant', [
            'tables' => DiningTable::query()
                ->with(['cleanedBy:id,name', 'cleaningStartedBy:id,name'])
                ->orderBy('table_number')
                ->get(),
        ]);
    }

    public function requestCleaning(DiningTable $diningTable): RedirectResponse
    {
        abort_unless($diningTable->status === 'ocupada', 422, 'A mesa não está ocupada.');

        $diningTable->update([
            'status' => 'aguardando-limpeza',
            'customer_left_at' => now(),
            'cleaning_started_at' => null,
            'cleaning_started_by' => null,
            'cleaned_at' => null,
            'cleaned_by' => null,
            'cleaning_duration_seconds' => null,
        ]);

        return back()->with('success', 'Limpeza solicitada.');
    }

    public function startCleaning(Request $request, DiningTable $diningTable): RedirectResponse
    {
        if ($diningTable->status === 'ocupada') {
            $request->validate(['clients_left' => ['accepted']], [
                'clients_left.accepted' => 'Confirme que os clientes já saíram.',
            ]);
            $customerLeftAt = now();
        } else {
            abort_unless(
                $diningTable->status === 'aguardando-limpeza',
                409,
                'Esta mesa não está aguardando limpeza.',
            );
            $customerLeftAt = $diningTable->customer_left_at ?? now();
        }

        $updated = DiningTable::query()
            ->whereKey($diningTable->id)
            ->whereIn('status', ['ocupada', 'aguardando-limpeza'])
            ->update([
                'status' => 'em-limpeza',
                'customer_left_at' => $customerLeftAt,
                'cleaning_started_at' => now(),
                'cleaning_started_by' => auth()->id(),
                'cleaned_at' => null,
                'cleaned_by' => null,
                'cleaning_duration_seconds' => null,
            ]);

        abort_unless($updated === 1, 409, 'Outro funcionário já assumiu esta limpeza.');

        return back()->with('success', 'Limpeza iniciada.');
    }

    public function confirmCleaning(DiningTable $diningTable): RedirectResponse
    {
        abort_unless($diningTable->status === 'em-limpeza', 422, 'A mesa não está em limpeza.');

        $finishedAt = now();
        $diningTable->update([
            'status' => 'limpeza-concluida',
            'cleaned_at' => $finishedAt,
            'cleaned_by' => auth()->id(),
            'cleaning_duration_seconds' => $diningTable->cleaning_started_at
                ? $diningTable->cleaning_started_at->diffInSeconds($finishedAt)
                : null,
        ]);

        return back()->with('success', 'Mesa limpa registrada.');
    }

    public function release(Request $request, DiningTable $diningTable): RedirectResponse
    {
        $request->validate([
            'command_checked' => ['accepted'],
        ], [
            'command_checked.accepted' => 'Confirme a conferência manual da comanda anterior.',
        ]);

        abort_unless(
            $diningTable->status === 'limpeza-concluida' && $diningTable->cleaned_at,
            422,
            'Confirme a limpeza antes de liberar a mesa.',
        );

        $diningTable->update([
            'status' => 'livre',
            'customer_left_at' => null,
            'cleaning_started_at' => null,
            'cleaned_at' => null,
            'cleaned_by' => null,
            'cleaning_started_by' => null,
            'cleaning_duration_seconds' => null,
        ]);

        return back()->with('success', 'Mesa liberada após conferência manual.');
    }
}
