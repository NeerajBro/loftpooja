<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\RestaurantController;
use App\Http\Controllers\Api\OutletController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\MenuItemController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\ReportController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::post('/v1/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:api')->prefix('v1')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);
    
    // Restaurants
    Route::apiResource('restaurants', RestaurantController::class);
    
    // Outlets
    Route::apiResource('outlets', OutletController::class);
    
    // Categories
    Route::apiResource('categories', CategoryController::class);
    
    // Menu Items
    Route::apiResource('menu-items', MenuItemController::class);
    
    // Orders
    Route::apiResource('orders', OrderController::class);
    Route::post('/orders/{order}/complete', [OrderController::class, 'complete']);
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel']);
    
    // Inventory
    Route::apiResource('inventory', InventoryController::class);
    Route::get('/inventory/low-stock', [InventoryController::class, 'lowStock']);
    
    // Reports
    Route::get('/reports/sales', [ReportController::class, 'sales']);
    Route::get('/reports/item-wise', [ReportController::class, 'itemWise']);
    Route::get('/reports/export', [ReportController::class, 'export']);
});

