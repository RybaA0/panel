<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Api\Webhooks\WingsMonitorWebhookController;

/*
|--------------------------------------------------------------------------
| Webhook Routes
|--------------------------------------------------------------------------
|
| Routes for external webhooks (Wings Monitor, etc.)
| These routes don't require standard authentication but use tokens
|
*/

Route::prefix('webhooks')->group(function () {
    // Wings Monitor Webhook Routes
    Route::prefix('wings')->group(function () {
        // Health check
        Route::get('health', [WingsMonitorWebhookController::class, 'health']);
        
        // Server error webhook (from Wings Monitor bridge)
        Route::post('server-error', [WingsMonitorWebhookController::class, 'serverError']);
    });
});