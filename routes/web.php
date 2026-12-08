<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReceptionController;
use App\Http\Controllers\SalonAssistantController;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::get('recepcao', [ReceptionController::class, 'index'])->name('reception');
    Route::get('auxiliar-salao', [SalonAssistantController::class, 'index'])->name('salon-assistant');
    Route::post('auxiliar-salao/mesas/{diningTable}/solicitar-limpeza', [SalonAssistantController::class, 'requestCleaning'])->name('salon-assistant.request-cleaning');
    Route::post('auxiliar-salao/mesas/{diningTable}/iniciar-limpeza', [SalonAssistantController::class, 'startCleaning'])->name('salon-assistant.start-cleaning');
    Route::post('auxiliar-salao/mesas/{diningTable}/confirmar-limpeza', [SalonAssistantController::class, 'confirmCleaning'])->name('salon-assistant.confirm-cleaning');
    Route::post('auxiliar-salao/mesas/{diningTable}/liberar', [SalonAssistantController::class, 'release'])->name('salon-assistant.release');
    Route::post('reservas', [ReceptionController::class, 'store'])->name('reservations.store');
    Route::post('fila-espera', [ReceptionController::class, 'storeWaitingGuest'])->name('waiting-guests.store');
    Route::post('fila-espera/{waitingGuest}/acomodar', [ReceptionController::class, 'accommodateWaitingGuest'])->name('waiting-guests.accommodate');
    Route::post('reservas/{reservation}/acomodar', [ReceptionController::class, 'accommodateReservation'])->name('reservations.accommodate');
    Route::put('reservas/{reservation}', [ReceptionController::class, 'update'])->name('reservations.update');
    Route::delete('reservas/{reservation}', [ReceptionController::class, 'destroy'])->name('reservations.destroy');
});

require __DIR__.'/settings.php';
