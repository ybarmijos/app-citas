<?php

use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;
use Src\OrientacionMedica\Application\Controllers\EvaluacionSintomasController;

Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function () {
    Route::post('evaluaciones-sintomas', [EvaluacionSintomasController::class, 'store'])
        ->middleware(['permission:symptom_evaluations.create', 'throttle:3,1'])
        ->name('evaluaciones-sintomas.store');
    Route::get('evaluaciones-sintomas/{id}', [EvaluacionSintomasController::class, 'show'])
        ->name('evaluaciones-sintomas.show');
});
