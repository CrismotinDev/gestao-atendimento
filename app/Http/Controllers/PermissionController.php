<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PermissionController extends Controller
{
    public const CATALOG = [
        'Operação' => [
            ['key' => 'dashboard.view', 'label' => 'Monitoramento'],
            ['key' => 'reception.view', 'label' => 'Central de atendimento'],
            ['key' => 'service-desk.view', 'label' => 'Atendimento do salão'],
            ['key' => 'tv.view', 'label' => 'Painel TV'],
            ['key' => 'tables.view', 'label' => 'Mapa de mesas'],
        ],
        'Administrativo' => [
            ['key' => 'purchases.view', 'label' => 'Compras'],
            ['key' => 'events.view', 'label' => 'Central de eventos'],
        ],
        'Financeiro e equipe' => [
            ['key' => 'expenses.view', 'label' => 'Despesas'],
            ['key' => 'employees.view', 'label' => 'Funcionários'],
        ],
        'Administração' => [
            ['key' => 'permissions.manage', 'label' => 'Gerenciar permissões'],
        ],
    ];

    public function index(): Response
    {
        return Inertia::render('Permissions', [
            'users' => User::query()->with('permissions:id,user_id,permission')->orderBy('name')->get()->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'permissionsConfigured' => (bool) $user->permissions_configured,
                'isSystemAdmin' => (bool) $user->is_system_admin,
                'permissions' => $user->permissions->pluck('permission')->values()->all(),
            ])->values()->all(),
            'catalog' => self::CATALOG,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->is_system_admin) {
            return back()->with('success', 'O administrador do sistema mantém acesso total.');
        }

        $allowed = collect(self::CATALOG)->flatten(1)->pluck('key')->all();
        $permissions = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in($allowed)],
        ])['permissions'] ?? [];

        $user->replacePermissions($permissions);

        return back()->with('success', 'Permissões atualizadas para ' . $user->name . '.');
    }
}
