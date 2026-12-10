<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Employee;
use App\Models\PurchaseList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    private const TYPES = ['Almoço ou evento', 'Fixa', 'Outras'];
    private const PAYMENT_METHODS = ['Pix', 'Dinheiro', 'Cartão de crédito', 'Cartão de débito', 'Boleto', 'Transferência', 'Outro'];
    private const DEFAULT_CATEGORIES = ['Carnes', 'Acompanhamentos', 'Bebidas', 'Funcionários', 'Churrasqueira', 'Limpeza', 'Descartáveis', 'Energia elétrica', 'Água', 'Internet', 'Sistemas', 'Taxas de cartão', 'Contabilidade', 'Marketing', 'Manutenção', 'Impostos', 'Outros'];

    public function index(Request $request): Response
    {
        foreach (self::DEFAULT_CATEGORIES as $name) {
            ExpenseCategory::firstOrCreate(['name' => $name], ['active' => true]);
        }

        $filtered = $this->query($request);
        $rows = (clone $filtered)->with('category')->latest('expense_date')->latest('id')->get();

        return Inertia::render('Expenses', [
            'expenses' => $rows->map(fn (Expense $expense): array => $this->serializeExpense($expense))->values()->all(),
            'indicators' => $this->indicators(clone $filtered),
            'categories' => ExpenseCategory::query()->where('active', true)->orderBy('name')->get(['id', 'name']),
            'all_categories' => ExpenseCategory::query()->orderBy('name')->get(['id', 'name', 'active']),
            'events' => PurchaseList::query()->whereNotNull('event')->where('event', '<>', '')->distinct()->orderBy('event')->pluck('event')->values(),
            'types' => self::TYPES,
            'payment_methods' => self::PAYMENT_METHODS,
            'active_employees' => Employee::query()
                ->where('active', true)
                ->orderBy('full_name')
                ->get(['id', 'full_name', 'primary_role', 'daily_rate'])
                ->map(fn (Employee $employee): array => [
                    'id' => $employee->id,
                    'full_name' => $employee->full_name,
                    'primary_role' => $employee->primary_role,
                    'daily_rate' => $employee->daily_rate !== null ? (float) $employee->daily_rate : null,
                ])
                ->values()
                ->all(),
            'filters' => $request->only(['start_date', 'end_date', 'event', 'category_id', 'expense_type', 'status', 'payment_method', 'search']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateExpense($request);
        $data['category_id'] ??= ExpenseCategory::firstOrCreate(['name' => 'Outros'], ['active' => true])->id;
        Expense::create([...$data, 'created_by' => $request->user()->id, 'status' => 'Pendente']);

        return back()->with('success', 'Despesa lançada com sucesso.');
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        abort_if($expense->status === 'Cancelado', 422, 'Despesas canceladas não podem ser editadas.');
        $data = $this->validateExpense($request);
        if (blank($data['category_id'] ?? null)) unset($data['category_id']);
        $expense->update($data);

        return back()->with('success', 'Despesa atualizada.');
    }

    public function markPaid(Request $request, Expense $expense): RedirectResponse
    {
        abort_if($expense->status === 'Cancelado', 422, 'Despesas canceladas não podem ser pagas.');
        $data = $request->validate([
            'paid_at' => ['required', 'date'],
            'payment_method' => ['required', Rule::in(self::PAYMENT_METHODS)],
        ]);
        $expense->update([...$data, 'status' => 'Pago', 'paid_by' => $request->user()->id]);

        return back()->with('success', 'Despesa marcada como paga.');
    }

    public function toggleTotals(Expense $expense): RedirectResponse
    {
        abort_if($expense->status === 'Cancelado', 422, 'Despesas canceladas não podem ser contabilizadas.');
        $expense->update(['include_in_totals' => ! $expense->include_in_totals]);

        return back()->with('success', $expense->include_in_totals ? 'Despesa incluída nos totais.' : 'Despesa retirada dos totais.');
    }

    public function cancel(Request $request, Expense $expense): RedirectResponse
    {
        abort_if($expense->status === 'Cancelado', 422, 'A despesa já está cancelada.');
        $expense->update(['status' => 'Cancelado', 'cancelled_by' => $request->user()->id, 'cancelled_at' => now()]);

        return back()->with('success', 'Despesa cancelada.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();

        return back()->with('success', 'Despesa removida.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:expense_categories,name']]);
        ExpenseCategory::create([...$data, 'active' => true]);

        return back()->with('success', 'Categoria criada.');
    }

    public function updateCategory(Request $request, ExpenseCategory $expenseCategory): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('expense_categories', 'name')->ignore($expenseCategory->id)]]);
        $expenseCategory->update($data);

        return back()->with('success', 'Categoria atualizada.');
    }

    public function destroyCategory(ExpenseCategory $expenseCategory): RedirectResponse
    {
        abort_if($expenseCategory->expenses()->exists(), 422, 'Não é possível excluir uma categoria utilizada em despesas.');
        $expenseCategory->delete();

        return back()->with('success', 'Categoria removida.');
    }

    private function query(Request $request)
    {
        return Expense::query()
            ->when($request->filled('start_date'), fn ($query) => $query->whereDate('expense_date', '>=', $request->date('start_date')))
            ->when($request->filled('end_date'), fn ($query) => $query->whereDate('expense_date', '<=', $request->date('end_date')))
            ->when($request->filled('event'), fn ($query) => $query->where('event', $request->string('event')->toString()))
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->integer('category_id')))
            ->when($request->filled('expense_type'), fn ($query) => $query->where('expense_type', $request->string('expense_type')->toString()))
            ->when($request->filled('payment_method'), fn ($query) => $query->where('payment_method', $request->string('payment_method')->toString()))
            ->when($request->filled('search'), fn ($query) => $query->where('description', 'ilike', '%' . $request->string('search')->toString() . '%'))
            ->when($request->filled('status'), function ($query) use ($request): void {
                $status = $request->string('status')->toString();
                if ($status === 'Vencido') $query->where('status', 'Pendente')->whereDate('due_date', '<', today());
                else $query->where('status', $status);
            });
    }

    private function indicators($query): array
    {
        $expenses = $query->get(['amount', 'expense_type', 'status', 'due_date', 'include_in_totals']);
        $active = $expenses->where('status', '<>', 'Cancelado')->where('include_in_totals', true);
        $overdue = $active->where('status', 'Pendente')->filter(fn (Expense $expense): bool => $expense->due_date?->isBefore(today()) ?? false);

        return [
            'total' => (float) $active->sum('amount'),
            'lunch' => (float) $active->where('expense_type', 'Almoço ou evento')->sum('amount'),
            'fixed' => (float) $active->where('expense_type', 'Fixa')->sum('amount'),
            'other' => (float) $active->where('expense_type', 'Outras')->sum('amount'),
            'paid' => (float) $active->where('status', 'Pago')->sum('amount'),
            'pending' => (float) $active->where('status', 'Pendente')->sum('amount'),
            'overdue' => (float) $overdue->sum('amount'),
        ];
    }

    private function validateExpense(Request $request): array
    {
        $data = $request->validate([
            'description' => ['required', 'string', 'max:180'],
            'category_id' => ['nullable', 'exists:expense_categories,id'],
            'expense_type' => ['required', Rule::in(self::TYPES)],
            'amount' => ['required', 'numeric', 'gt:0'],
            'expense_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'event' => ['nullable', 'string', 'max:160'],
            'supplier' => ['nullable', 'string', 'max:160'],
            'payment_method' => ['nullable', Rule::in(self::PAYMENT_METHODS)],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        return $data;
    }

    private function serializeExpense(Expense $expense): array
    {
        $overdue = $expense->status === 'Pendente' && ($expense->due_date?->isBefore(today()) ?? false);
        return [
            'id' => $expense->id,
            'description' => $expense->description,
            'category_id' => $expense->category_id,
            'category' => $expense->category?->name,
            'expense_type' => $expense->expense_type,
            'amount' => (float) $expense->amount,
            'expense_date' => $expense->expense_date?->format('Y-m-d'),
            'due_date' => $expense->due_date?->format('Y-m-d'),
            'paid_at' => $expense->paid_at?->format('Y-m-d'),
            'event' => $expense->event,
            'supplier' => $expense->supplier,
            'payment_method' => $expense->payment_method,
            'status' => $overdue ? 'Vencido' : $expense->status,
            'include_in_totals' => (bool) $expense->include_in_totals,
            'notes' => $expense->notes,
        ];
    }
}
