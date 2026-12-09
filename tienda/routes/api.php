<?php

use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProductoController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // AUTENTICACIÓN Y PERFIL
    Route::post('auth/register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1');
    Route::post('auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');
    Route::post('auth/logout', [AuthController::class, 'logout'])
        ->middleware('auth:sanctum');
    Route::get('auth/me', [AuthController::class, 'me'])
        ->middleware('auth:sanctum');
    Route::put('perfil', [ProfileController::class, 'update'])
        ->middleware('auth:sanctum');

    // PRODUCTOS
    Route::get('productos', [ProductoController::class, 'index']);
    Route::get('productos/recomendados', [ProductoController::class, 'recomendados']);
    Route::get('productos/{slug}', [ProductoController::class, 'show']);
    Route::get('productos/{slug}/related', [ProductoController::class, 'related']);
    Route::get('categorias/', [CategoriaController::class, 'index']);
    Route::get('categorias/', [CategoriaController::class, 'index']);
    
});
