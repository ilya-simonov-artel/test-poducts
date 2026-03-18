<?php

use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Middleware\AutoDocCollectMiddleware;
use Illuminate\Support\Facades\Route;

Route::middleware(AutoDocCollectMiddleware::class)->prefix('v1')->group(function (): void {
    Route::get('/products', [ProductController::class, 'search']);

    Route::get('/orders', [OrderController::class, 'search']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:orders');
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);
});
