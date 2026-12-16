<?php

use App\Http\Controllers\Api\GoWAWebhookController;
use App\Http\Controllers\Api\WhatsappGatewayWebhookController;
use Illuminate\Support\Facades\Route;

Route::match(['GET', 'POST'], '/webhook/gowa', [GoWAWebhookController::class, 'receive']);
Route::post('/webhook/wa-gateway', [WhatsappGatewayWebhookController::class, 'receive']);
