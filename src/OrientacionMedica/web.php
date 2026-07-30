<?php

use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;
use Src\OrientacionMedica\Application\Controllers\OrientacionMedicaWebController;

Route::prefix('orientacion-medica')
    ->name('orientacion-medica.')
    ->middleware(['auth', EnsureUserIsActive::class, 'permission:symptom_evaluations.create'])
    ->group(function () {
        Route::get('/', [OrientacionMedicaWebController::class, 'index'])->name('index');
        Route::post('/', [OrientacionMedicaWebController::class, 'store'])
            ->middleware('throttle:3,1')
            ->name('store');
    });
