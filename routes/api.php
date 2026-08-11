<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TicketController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Açık API Rotaları
Route::post('/login', [AuthController::class, 'login'])->name('api.login');

// Sanctum Yetkilendirmeli Rotalar
Route::middleware('auth:sanctum')->group(function () {

    // Output/Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

    // Ticket Endpoints
    Route::get('/tickets', [TicketController::class, 'index'])->name('api.tickets.index');
    Route::post('/tickets', [TicketController::class, 'store'])->name('api.tickets.store');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('api.tickets.show');
});
