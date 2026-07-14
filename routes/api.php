<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\Operations\OutboxController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PaymentSimulatorController;
use App\Http\Controllers\Api\V1\PaymentWebhookController;
use App\Http\Controllers\Api\V1\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::prefix('auth')->middleware('throttle:auth')->group(function (): void {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('token', [AuthController::class, 'token']);
    });

    Route::get('products', [ProductController::class, 'index'])->middleware('throttle:api');
    Route::get('products/{product}', [ProductController::class, 'show'])->middleware('throttle:api');

    Route::post('webhooks/payments', PaymentWebhookController::class)->middleware('throttle:webhooks');

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
        Route::delete('auth/token', [AuthController::class, 'revoke']);

        Route::get('orders', [OrderController::class, 'index'])->middleware('abilities:orders:read');
        Route::post('orders', [OrderController::class, 'store'])->middleware('abilities:orders:write');
        Route::get('orders/{order}', [OrderController::class, 'show'])->middleware('abilities:orders:read');
        Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->middleware('abilities:orders:write');
        Route::post('orders/{order}/payments', [PaymentController::class, 'store'])->middleware('abilities:orders:write');

        Route::post('payment-simulator/{payment}/succeed', [PaymentSimulatorController::class, 'succeed']);
        Route::post('payment-simulator/{payment}/fail', [PaymentSimulatorController::class, 'fail']);

        Route::get('operations/outbox', [OutboxController::class, 'index'])->middleware('abilities:operations');
        Route::post('operations/outbox/{message}/retry', [OutboxController::class, 'retry'])->middleware('abilities:operations');
    });
});
