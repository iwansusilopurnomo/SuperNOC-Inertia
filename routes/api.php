<?php

use App\Http\Controllers\Api\GoWAWebhookController;
use Illuminate\Support\Facades\Route;

Route::match(['GET', 'POST'], '/webhook/gowa', [GoWAWebhookController::class, 'receive']);
