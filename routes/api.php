<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RestauranteController;
use App\Http\Controllers\MesaController;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\AuthController;


Route::get('/test', function () {
    return response()->json(['message' => 'API de TableBit funcionando']);
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);


Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
});


Route::post('/disponibilidad', [ReservaController::class, 'disponibilidad']);


Route::post('/reserva-automatica', [ReservaController::class, 'reservaAutomatica'])
    ->middleware(['auth:sanctum', 'role:cliente']);


Route::post('/mesas', [MesaController::class, 'store'])
    ->middleware('role:admin_restaurante');


Route::post('/restaurantes', [RestauranteController::class, 'store'])
    ->middleware('role:superadmin');


Route::resource('restaurantes', RestauranteController::class);
Route::resource('mesas', MesaController::class);
Route::resource('reservas', ReservaController::class);
Route::resource('usuarios', UsuarioController::class);


Route::get('/calendario/restaurante/{id}', [ReservaController::class, 'calendarioRestaurante']);
Route::get('/dashboard/restaurante/{id}', [ReservaController::class, 'dashboardRestaurante']);
Route::get('/buscar-restaurantes', [RestauranteController::class, 'buscar']);
Route::get('/restaurantes/{id}', [RestauranteController::class, 'showPublic']);
Route::get('/mis-reservas', [ReservaController::class, 'misReservas']);
Route::patch('/reservas/{id}/cancelar', [ReservaController::class, 'cancelar']);