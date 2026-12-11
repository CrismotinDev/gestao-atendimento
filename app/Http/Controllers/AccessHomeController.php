<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccessHomeController extends Controller
{
    private const MODULES = [
        ['permission' => 'dashboard.view', 'title' => 'Monitoramento', 'description' => 'Acompanhe a operação do restaurante.', 'href' => '/dashboard', 'icon' => 'mdi-view-dashboard-outline'],
        ['permission' => 'reception.view', 'title' => 'Central de atendimento', 'description' => 'Gerencie recepção, reservas e fila de espera.', 'href' => '/recepcao', 'icon' => 'mdi-account-concierge'],
        ['permission' => 'service-desk.view', 'title' => 'Atendimento do salão', 'description' => 'Acompanhe os atendimentos em andamento.', 'href' => '/atendimento-salao', 'icon' => 'mdi-silverware-fork-knife'],
        ['permission' => 'tv.view', 'title' => 'Painel TV', 'description' => 'Exiba a fila de atendimento na televisão.', 'href' => '/atendimento-salao?tv=1', 'icon' => 'mdi-television'],
        ['permission' => 'tables.view', 'title' => 'Mapa de mesas', 'description' => 'Visualize a situação das mesas.', 'href' => '/mapa-mesas', 'icon' => 'mdi-table-furniture'],
        ['permission' => 'purchases.view', 'title' => 'Compras', 'description' => 'Organize listas e itens de compras.', 'href' => '/compras', 'icon' => 'mdi-cart-outline'],
        ['permission' => 'events.view', 'title' => 'Central de eventos', 'description' => 'Consulte e gerencie os eventos.', 'href' => '/eventos', 'icon' => 'mdi-calendar-star'],
        ['permission' => 'expenses.view', 'title' => 'Despesas', 'description' => 'Acompanhe o controle financeiro.', 'href' => '/financeiro/despesas', 'icon' => 'mdi-wallet-outline'],
        ['permission' => 'employees.view', 'title' => 'Funcionários', 'description' => 'Gerencie a equipe e os acessos.', 'href' => '/equipe/funcionarios', 'icon' => 'mdi-account-group-outline'],
        ['permission' => 'permissions.manage', 'title' => 'Permissões', 'description' => 'Configure os acessos dos usuários.', 'href' => '/administracao/permissoes', 'icon' => 'mdi-shield-account-outline'],
    ];

    public function index(Request $request): Response
    {
        return Inertia::render('AccessHome', [
            'modules' => collect(self::MODULES)->filter(
                fn (array $module): bool => $request->user()->hasPermission($module['permission']),
            )->values()->all(),
        ]);
    }
}
