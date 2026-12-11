<?php

use App\Http\Controllers\Api\V1\ClienteController;
use App\Http\Controllers\Api\V1\ParametrosController;
use App\Http\Controllers\Api\V1\SimuladorController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/clientes', [ClienteController::class, 'index']);
    Route::post('/clientes', [ClienteController::class, 'store']);
    Route::patch('/clientes/{id}/checklist/{clave}', [ClienteController::class, 'toggleChecklist']);

    Route::post('/simuladores/resico-iva-7-vs-16', [SimuladorController::class, 'resicoIva']);
    Route::post('/simuladores/corporativo-50m', [SimuladorController::class, 'corporativo50M']);
    Route::post('/simuladores/estimulo-100', [SimuladorController::class, 'estimulo100']);
    Route::post('/simuladores/anual-pf', [SimuladorController::class, 'anualPf']);
    Route::post('/simuladores/arrendamiento', [SimuladorController::class, 'arrendamiento']);

    Route::get('/parametros/{ejercicio}', [ParametrosController::class, 'show']);
    Route::patch('/parametros/{ejercicio}/uma', [ParametrosController::class, 'updateUma']);
});
