<?php

use App\Http\Controllers\TelegramBringWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('webhooks/telegram/bring', TelegramBringWebhookController::class)
    ->middleware('throttle:30,1')
    ->name('webhooks.telegram.bring');
