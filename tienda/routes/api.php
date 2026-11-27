<?php

use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\ProductoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    // PRODUCTOS
    Route::get('productos', [ProductoController::class, 'index']);
    Route::get('productos/recomendados', [ProductoController::class, 'recomendados']);
    Route::get('productos/{producto}', [ProductoController::class, 'show']);
    Route::get('productos/{slug}', [ProductoController::class, 'show']);
    Route::get('productos/{slug}/related', [ProductoController::class, 'related']);
    Route::get('categorias/', [CategoriaController::class, 'index']);
    Route::get('categorias/', [CategoriaController::class, 'index']);
    
});
