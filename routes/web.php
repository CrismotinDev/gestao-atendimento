<?php

use App\Http\Controllers\ReceptionController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\AccessHomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'access.home' : 'login');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('inicio', [AccessHomeController::class, 'index'])->name('access.home');
    Route::get('dashboard', [ReceptionController::class, 'dashboard'])->middleware('permission:dashboard.view')->name('dashboard');
    Route::get('compras', [PurchaseController::class, 'index'])->middleware('permission:purchases.view')->name('purchases.index');
    Route::get('financeiro/despesas', [ExpenseController::class, 'index'])->middleware('permission:expenses.view')->name('expenses.index');
    Route::get('equipe/funcionarios', [EmployeeController::class, 'index'])->middleware('permission:employees.view')->name('employees.index');
    Route::post('equipe/funcionarios', [EmployeeController::class, 'store'])->middleware('permission:employees.view')->name('employees.store');
    Route::put('equipe/funcionarios/{employee}', [EmployeeController::class, 'update'])->middleware('permission:employees.view')->name('employees.update');
    Route::get('eventos', [EventController::class, 'index'])->middleware('permission:events.view')->name('events.index');
    Route::post('eventos', [EventController::class, 'store'])->name('events.store');
    Route::put('eventos/{event}', [EventController::class, 'update'])->name('events.update');
    Route::get('eventos/{event}/contrato', [EventController::class, 'contract'])->name('events.contract');
    Route::get('administracao/permissoes', [PermissionController::class, 'index'])->middleware('permission:permissions.manage')->name('permissions.index');
    Route::put('administracao/permissoes/{user}', [PermissionController::class, 'update'])->middleware('permission:permissions.manage')->name('permissions.update');
    Route::post('financeiro/despesas', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::put('financeiro/despesas/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
    Route::post('financeiro/despesas/{expense}/pagar', [ExpenseController::class, 'markPaid'])->name('expenses.pay');
    Route::post('financeiro/despesas/{expense}/contabilizar', [ExpenseController::class, 'toggleTotals'])->name('expenses.toggle-totals');
    Route::post('financeiro/despesas/{expense}/cancelar', [ExpenseController::class, 'cancel'])->name('expenses.cancel');
    Route::delete('financeiro/despesas/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
    Route::post('financeiro/categorias', [ExpenseController::class, 'storeCategory'])->name('expense-categories.store');
    Route::put('financeiro/categorias/{expenseCategory}', [ExpenseController::class, 'updateCategory'])->name('expense-categories.update');
    Route::delete('financeiro/categorias/{expenseCategory}', [ExpenseController::class, 'destroyCategory'])->name('expense-categories.destroy');
    Route::post('compras', [PurchaseController::class, 'store'])->name('purchases.store');
    Route::put('compras/{purchaseList}', [PurchaseController::class, 'update'])->name('purchases.update');
    Route::delete('compras/{purchaseList}', [PurchaseController::class, 'destroy'])->name('purchases.destroy');
    Route::post('compras/{purchaseList}/concluir', [PurchaseController::class, 'complete'])->name('purchases.complete');
    Route::post('compras/{purchaseList}/duplicar', [PurchaseController::class, 'duplicate'])->name('purchases.duplicate');
    Route::get('compras/{purchaseList}/pdf', [PurchaseController::class, 'pdf'])->name('purchases.pdf');
    Route::post('compras/{purchaseList}/itens', [PurchaseController::class, 'storeItem'])->name('purchases.items.store');
    Route::post('compras/{purchaseList}/itens/todos', [PurchaseController::class, 'toggleAllItems'])->name('purchases.items.toggle-all');
    Route::put('compras/{purchaseList}/itens/{purchaseListItem}', [PurchaseController::class, 'updateItem'])->name('purchases.items.update');
    Route::delete('compras/{purchaseList}/itens/{purchaseListItem}', [PurchaseController::class, 'destroyItem'])->name('purchases.items.destroy');
    Route::get('recepcao', [ReceptionController::class, 'index'])->middleware('permission:reception.view')->name('reception');
    Route::get('recepcao/dados', [ReceptionController::class, 'receptionData'])->name('reception.data');
    Route::get('mapa-mesas', [ReceptionController::class, 'tableConfiguration'])->middleware('permission:tables.view')->name('tables.configuration');
    Route::get('atendimento-salao', [ReceptionController::class, 'serviceDesk'])->middleware('permission:service-desk.view')->name('service-desk');
    Route::get('atendimento-salao/dados', [ReceptionController::class, 'serviceDeskData'])->name('service-desk.data');
    Route::post('mesas/{diningTable}/liberar', [ReceptionController::class, 'releaseTable'])->name('tables.release');
    Route::post('evento/encerrar', [ReceptionController::class, 'closeEvent'])->name('event.close');
    Route::post('mesas/{diningTable}/transferir', [ReceptionController::class, 'transferTable'])->name('tables.transfer');
    Route::post('primeiros-atendimentos/{firstServiceQueue}/assumir', [ReceptionController::class, 'assumeFirstService'])->name('first-services.assume');
    Route::post('primeiros-atendimentos/{firstServiceQueue}/concluir', [ReceptionController::class, 'completeFirstService'])->name('first-services.complete');
    Route::post('primeiros-atendimentos/{firstServiceQueue}/atribuir', [ReceptionController::class, 'assignFirstService'])->name('first-services.assign');
    Route::put('mesas/{diningTable}/capacidade', [ReceptionController::class, 'updateTableCapacity'])->name('tables.capacity');
    Route::post('reservas', [ReceptionController::class, 'store'])->name('reservations.store');
    Route::post('fila-espera', [ReceptionController::class, 'storeWaitingGuest'])->name('waiting-guests.store');
    Route::post('fila-espera/{waitingGuest}/acomodar', [ReceptionController::class, 'accommodateWaitingGuest'])->name('waiting-guests.accommodate');
    Route::delete('fila-espera/{waitingGuest}', [ReceptionController::class, 'destroyWaitingGuest'])->name('waiting-guests.destroy');
    Route::post('reservas/{reservation}/acomodar', [ReceptionController::class, 'accommodateReservation'])->name('reservations.accommodate');
    Route::put('reservas/{reservation}', [ReceptionController::class, 'update'])->name('reservations.update');
    Route::delete('reservas/{reservation}', [ReceptionController::class, 'destroy'])->name('reservations.destroy');
});

require __DIR__.'/settings.php';
