<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarritoController;
use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\DireccionController;
use App\Http\Controllers\Api\FavoritoController;
use App\Http\Controllers\Api\PedidoController;
use App\Http\Controllers\Api\ProductoController;
use App\Http\Controllers\Api\ProfileController;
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

    // Consulta sin persistencia para mostrar variantes del carrito de invitado.
    Route::post('carrito/consultar', [CarritoController::class, 'inspectGuest']);

    // Carrito persistente de la cuenta.
    Route::prefix('carrito')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [CarritoController::class, 'show']);
        Route::post('/items', [CarritoController::class, 'store']);
        Route::patch('/items/{id}', [CarritoController::class, 'update']);
        Route::delete('/items/{id}', [CarritoController::class, 'destroy']);
        Route::delete('/', [CarritoController::class, 'clear']);
        Route::post('/sincronizar', [CarritoController::class, 'synchronize']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('checkout', [PedidoController::class, 'checkout']);
        Route::post('pedidos', [PedidoController::class, 'store']);
        Route::get('pedidos', [PedidoController::class, 'index']);
        Route::get('pedidos/{numeroOrden}', [PedidoController::class, 'show']);

        Route::get('direcciones', [DireccionController::class, 'index']);
        Route::post('direcciones', [DireccionController::class, 'store']);
        Route::put('direcciones/{id}', [DireccionController::class, 'update']);
        Route::delete('direcciones/{id}', [DireccionController::class, 'destroy']);
        Route::patch('direcciones/{id}/predeterminada', [DireccionController::class, 'makeDefault']);

        Route::get('favoritos', [FavoritoController::class, 'index']);
        Route::post('favoritos', [FavoritoController::class, 'store']);
        Route::post('favoritos/sincronizar', [FavoritoController::class, 'synchronize']);
        Route::delete('favoritos/{productoId}', [FavoritoController::class, 'destroy']);
    });

});
