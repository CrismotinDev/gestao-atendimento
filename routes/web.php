<?php

use App\Http\Controllers\ReceptionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'reception' : 'login');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', [ReceptionController::class, 'dashboard'])->name('dashboard');
    Route::get('recepcao', [ReceptionController::class, 'index'])->name('reception');
    Route::get('recepcao/dados', [ReceptionController::class, 'receptionData'])->name('reception.data');
    Route::get('mapa-mesas', [ReceptionController::class, 'tableConfiguration'])->name('tables.configuration');
    Route::get('atendimento-salao', [ReceptionController::class, 'serviceDesk'])->name('service-desk');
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
    Route::post('reservas/{reservation}/acomodar', [ReceptionController::class, 'accommodateReservation'])->name('reservations.accommodate');
    Route::put('reservas/{reservation}', [ReceptionController::class, 'update'])->name('reservations.update');
    Route::delete('reservas/{reservation}', [ReceptionController::class, 'destroy'])->name('reservations.destroy');
});

require __DIR__.'/settings.php';
