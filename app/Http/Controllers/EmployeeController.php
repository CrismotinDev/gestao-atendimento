<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    private const ROLES = [
        'Garçom', 'Garçom de bebidas', 'Tirar pedido', 'Balcão de comida',
        'Auxiliar de salão', 'Recepção', 'Cozinha', 'Churrasqueira', 'Caixa',
    ];

    private const PIX_KEY_TYPES = ['CPF/CNPJ', 'Telefone', 'E-mail', 'Chave aleatória'];

    public function index(Request $request): Response
    {
        $allEmployees = Employee::query()->get(['active', 'daily_rate']);
        $employees = Employee::query()
            ->when($request->filled('search'), fn ($query) => $query->where('full_name', 'ilike', '%' . $request->string('search')->toString() . '%'))
            ->when($request->filled('active'), fn ($query) => $query->where('active', $request->boolean('active')))
            ->orderByDesc('active')
            ->orderBy('full_name')
            ->get();

        return Inertia::render('Employees', [
            'employees' => $employees->map(fn (Employee $employee): array => $this->serializeEmployee($employee))->values()->all(),
            'indicators' => [
                'total' => $allEmployees->count(),
                'active' => $allEmployees->where('active', true)->count(),
                'inactive' => $allEmployees->where('active', false)->count(),
                'daily_cost' => (float) $allEmployees->where('active', true)->sum('daily_rate'),
            ],
            'roles' => self::ROLES,
            'pix_key_types' => self::PIX_KEY_TYPES,
            'filters' => $request->only(['search', 'active']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Employee::create([
            ...$this->validateEmployee($request),
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Funcionário cadastrado com sucesso.');
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $employee->update($this->validateEmployee($request));

        return back()->with('success', 'Funcionário atualizado.');
    }

    private function validateEmployee(Request $request): array
    {
        return $request->validate([
            'full_name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'primary_role' => ['required', 'string', Rule::in(self::ROLES)],
            'additional_roles' => ['nullable', 'array'],
            'additional_roles.*' => ['string', Rule::in(self::ROLES)],
            'daily_rate' => ['nullable', 'numeric', 'min:0'],
            'pix_key_type' => ['nullable', Rule::in(self::PIX_KEY_TYPES)],
            'pix_key' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'active' => ['required', 'boolean'],
        ]);
    }

    private function serializeEmployee(Employee $employee): array
    {
        return [
            'id' => $employee->id,
            'full_name' => $employee->full_name,
            'phone' => $employee->phone,
            'primary_role' => $employee->primary_role,
            'additional_roles' => $employee->additional_roles ?? [],
            'daily_rate' => $employee->daily_rate !== null ? (float) $employee->daily_rate : null,
            'pix_key_type' => $employee->pix_key_type,
            'pix_key' => $employee->pix_key,
            'notes' => $employee->notes,
            'active' => $employee->active,
        ];
    }
}
