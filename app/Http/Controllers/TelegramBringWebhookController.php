<?php

namespace App\Http\Controllers;

use App\Jobs\ImportWhippToBringJob;
use App\Services\TelegramBotService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TelegramBringWebhookController extends Controller
{
    public function __invoke(Request $request, TelegramBotService $telegram): Response
    {
        $bot = $telegram->findForWebhook($request);
        $message = $request->input('message') ?? $request->input('edited_message');

        if ($bot !== null && is_array($message)) {
            if (config('services.telegram_bring.import_sync', false)) {
                ImportWhippToBringJob::dispatchSync($message, $bot->id);
            } else {
                ImportWhippToBringJob::dispatch($message, $bot->id);
            }
        }

        return response()->noContent();
    }
}
