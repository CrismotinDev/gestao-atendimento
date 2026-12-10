<?php

namespace App\Http\Controllers;

use App\Models\PurchaseList;
use App\Models\PurchaseListItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseController extends Controller
{
    private const UNITS = ['kg', 'g', 'un', 'pct', 'cx', 'L', 'ml', 'fardo', 'dúzia'];
    private const CATEGORIES = ['Carnes', 'Hortifruti', 'Mercearia', 'Bebidas', 'Produtos de limpeza', 'Descartáveis', 'Temperos', 'Outros'];

    public function index(Request $request): Response
    {
        return Inertia::render('Purchases', [
            'lists' => fn (): array => $this->listSummaries(),
            'active_list' => function () use ($request): ?array {
                $selectedId = $request->integer('list') ?: PurchaseList::query()->latest('id')->value('id');
                $activeList = $selectedId ? PurchaseList::query()->with('items')->find($selectedId) : null;

                return $activeList ? $this->serializeList($activeList) : null;
            },
            'units' => self::UNITS,
            'categories' => self::CATEGORIES,
        ]);
    }

    private function listSummaries(): array
    {
        return PurchaseList::query()
            ->withCount(['items', 'items as pending_items_count' => fn ($query) => $query->where('status', 'Pendente')])
            ->with('items:id,purchase_list_id,quantity,unit_price')
            ->latest()
            ->get()
            ->map(fn (PurchaseList $list): array => [
                'id' => $list->id,
                'name' => $list->name,
                'planned_date' => $list->planned_date?->format('Y-m-d'),
                'event' => $list->event,
                'notes' => $list->notes,
                'status' => $list->status,
                'items_count' => $list->items_count,
                'pending_items_count' => $list->pending_items_count,
                'estimated_total' => $list->items->whereNotNull('unit_price')->sum(fn (PurchaseListItem $item): float => (float) $item->quantity * (float) $item->unit_price),
            ])
            ->values()
            ->all();
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateList($request);
        $list = PurchaseList::create([...$data, 'created_by' => $request->user()->id, 'status' => 'Aberta']);

        return to_route('purchases.index', ['list' => $list->id])->with('success', 'Lista de compras criada.');
    }

    public function update(Request $request, PurchaseList $purchaseList): RedirectResponse
    {
        $purchaseList->update($this->validateList($request));

        return back()->with('success', 'Lista de compras atualizada.');
    }

    public function destroy(PurchaseList $purchaseList): RedirectResponse
    {
        $purchaseList->delete();

        return to_route('purchases.index')->with('success', 'Lista de compras removida.');
    }

    public function complete(Request $request, PurchaseList $purchaseList): RedirectResponse
    {
        $purchaseList->update([
            'status' => $request->string('status')->toString() === 'Cancelada' ? 'Cancelada' : 'Concluída',
            'completed_at' => now(),
            'completed_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Situação da lista atualizada.');
    }

    public function duplicate(Request $request, PurchaseList $purchaseList): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'planned_date' => ['nullable', 'date'],
            'copy_prices' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($purchaseList, $data, $request, &$copy): void {
            $copy = PurchaseList::create([
                'created_by' => $request->user()->id,
                'name' => $data['name'],
                'planned_date' => $data['planned_date'] ?? null,
                'event' => $purchaseList->event,
                'notes' => $purchaseList->notes,
                'status' => 'Aberta',
            ]);

            foreach ($purchaseList->items as $item) {
                $copy->items()->create([
                    'product_name' => $item->product_name,
                    'quantity' => $item->quantity,
                    'unit' => $item->unit,
                    'category' => $item->category,
                    'unit_price' => ($data['copy_prices'] ?? false) ? $item->unit_price : null,
                    'notes' => $item->notes,
                    'status' => 'Pendente',
                ]);
            }
        });

        return to_route('purchases.index', ['list' => $copy->id])->with('success', 'Lista duplicada com sucesso.');
    }

    public function pdf(Request $request, PurchaseList $purchaseList)
    {
        $selectedIds = collect($request->input('items', []))->map(fn ($id): int => (int) $id)->filter();
        $items = $purchaseList->items()
            ->when($selectedIds->isNotEmpty(), fn ($query) => $query->whereIn('id', $selectedIds))
            ->orderBy('product_name')
            ->get();

        abort_if($items->isEmpty(), 422, 'Selecione pelo menos um item para gerar o PDF.');

        return Pdf::loadView('purchases.pdf', [
            'list' => $purchaseList,
            'items' => $items,
            'total' => $items->whereNotNull('unit_price')->sum(fn (PurchaseListItem $item): float => (float) $item->quantity * (float) $item->unit_price),
        ])->setPaper('a4')->download('lista-de-compras-' . $purchaseList->id . '.pdf');
    }

    public function storeItem(Request $request, PurchaseList $purchaseList): RedirectResponse
    {
        $purchaseList->items()->create($this->validateItem($request));

        return back()->with('success', 'Produto adicionado à lista.');
    }

    public function updateItem(Request $request, PurchaseList $purchaseList, PurchaseListItem $purchaseListItem): RedirectResponse
    {
        abort_unless($purchaseListItem->purchase_list_id === $purchaseList->id, 404);
        $data = $this->validateItem($request);
        $data['status'] = $request->string('status')->toString() === 'Comprado' ? 'Comprado' : 'Pendente';
        $data['purchased_by'] = $data['status'] === 'Comprado' ? $request->user()->id : null;
        $data['purchased_at'] = $data['status'] === 'Comprado' ? now() : null;
        $purchaseListItem->update($data);

        return back()->with('success', 'Produto atualizado.');
    }

    public function toggleAllItems(Request $request, PurchaseList $purchaseList): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', 'in:Pendente,Comprado']])['status'];
        $purchaseList->items()->update([
            'status' => $status,
            'purchased_by' => $status === 'Comprado' ? $request->user()->id : null,
            'purchased_at' => $status === 'Comprado' ? now() : null,
        ]);

        return back()->with('success', 'Itens atualizados.');
    }

    public function destroyItem(PurchaseList $purchaseList, PurchaseListItem $purchaseListItem): RedirectResponse
    {
        abort_unless($purchaseListItem->purchase_list_id === $purchaseList->id, 404);
        $purchaseListItem->delete();

        return back()->with('success', 'Produto removido da lista.');
    }

    private function validateList(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'planned_date' => ['nullable', 'date'],
            'event' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], ['name.required' => 'Informe o nome da lista.']);
    }

    private function validateItem(Request $request): array
    {
        return $request->validate([
            'product_name' => ['required', 'string', 'max:160'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit' => ['required', Rule::in(self::UNITS)],
            'category' => ['nullable', Rule::in(self::CATEGORIES)],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'product_name.required' => 'Informe o nome do produto.',
            'quantity.gt' => 'A quantidade deve ser maior que zero.',
            'unit.required' => 'Selecione a unidade de medida.',
        ]);
    }

    private function serializeList(PurchaseList $list): array
    {
        return [
            'id' => $list->id,
            'name' => $list->name,
            'planned_date' => $list->planned_date?->format('Y-m-d'),
            'event' => $list->event,
            'notes' => $list->notes,
            'status' => $list->status,
            'items' => $list->items->map(fn (PurchaseListItem $item): array => [
                'id' => $item->id,
                'product_name' => $item->product_name,
                'quantity' => (float) $item->quantity,
                'unit' => $item->unit,
                'category' => $item->category,
                'unit_price' => $item->unit_price === null ? null : (float) $item->unit_price,
                'notes' => $item->notes,
                'status' => $item->status,
                'purchased_at' => $item->purchased_at?->toIso8601String(),
            ])->values(),
        ];
    }
}
