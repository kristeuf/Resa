<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\ProductController;
use App\Http\Controllers\API\ShopController;
use App\Http\Controllers\API\ReservationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

//Route::get('/user', function (Request $request) {
//    return $request->user();
//})->middleware('auth:sanctum');
// Routes protégées par Sanctum
Route::middleware('auth:sanctum')->group(function () {

    // Infos utilisateur courant
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Produits
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{product}', [ProductController::class, 'show']);
    Route::post('/products', [ProductController::class, 'store']);
    Route::put('/products/{product}', [ProductController::class, 'update']);
    Route::delete('/products/{product}', [ProductController::class, 'destroy']);

    // Boutiques
    Route::get('/shops', [ShopController::class, 'index']);
    Route::get('/shops/{shop}', [ShopController::class, 'show']);

    Route::apiResource('reservations', ReservationController::class);

//    Route::get('/reservations', [ReservationController::class, 'index']);
//    Route::get('/reservations/{reservation}', [ReservationController::class, 'show']);
    // Logout (toujours en POST)
//    Route::post('/logout', [AuthController::class, 'logout']);
});

    Route::post('/logout', [AuthController::class, 'logout']);
// Auth publique
Route::prefix('auth')->as('auth.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->name('login');
});
