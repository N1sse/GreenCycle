<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\TreeCareController;
use App\Http\Controllers\TreeController;
use App\Http\Controllers\TreeHarvestController;
use App\Http\Controllers\UseItemController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ------------------ Authentication Part ------------------
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::post('/logout', [AuthController::class, 'logout'])
        ->middleware('auth:sanctum');
});

// ------------------ Authenticated Routes ------------------
Route::middleware('auth:sanctum')->group(function () {

    // ----------- Authenticated User -----------
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // ----------- Trees -----------
    Route::get('/trees', [TreeController::class, 'index']);
    Route::post('/trees', [TreeController::class, 'store']);
    Route::get('/trees/{tree}', [TreeController::class, 'show']);
    Route::delete('/trees/{tree}', [TreeController::class, 'destroy']);

    // ----------- Tree Care -----------
    Route::post('/trees/{tree}/care', [TreeCareController::class, 'care']);

    // ----------- Tree Harvest -----------
    Route::post('/trees/{tree}/harvest', [TreeHarvestController::class, 'harvest']);

    // ----------- Use Items -----------
    Route::post('/items/{item}/use', [UseItemController::class, 'use']);

    // ----------- Shop -----------
    Route::get('/items', [ItemController::class, 'index']);

    // ----------- Inventory -----------
    Route::get('/inventory', [InventoryController::class, 'index']);

    // ----------- Purchase -----------
    Route::post('/items/{item}/purchase', [PurchaseController::class, 'store']);
});
