<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ControlActionController;
use App\Http\Controllers\Api\V1\TraceabilityController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login');

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('me', [AuthController::class, 'me'])->name('me');
});

// Prototipe MES (demo tanpa login): closed-loop control dan traceability lot 2 arah.
Route::middleware('throttle:60,1')->group(function () {
    Route::post('control-actions', [ControlActionController::class, 'store'])->name('control-actions.store');
    Route::post('control-actions/{controlAction}/acknowledge', [ControlActionController::class, 'acknowledge'])->name('control-actions.acknowledge');
    Route::get('traceability/lots/{lotNumber}', [TraceabilityController::class, 'search'])->name('traceability.lot');
    Route::get('traceability/search', [TraceabilityController::class, 'search'])->name('traceability.search');
});
