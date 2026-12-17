<?php

namespace App\Http\Controllers;

use App\Jobs\ImportWhippToBringJob;
use App\Models\TelegramBringImportLog;
use App\Services\TelegramBotService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

class TelegramBringWebhookController extends Controller
{
    public function __invoke(Request $request, TelegramBotService $telegram): Response
    {
        $bot = $telegram->findForWebhook($request);
        $message = $request->input('message') ?? $request->input('edited_message');

        if ($bot !== null && is_array($message)) {
            $importLogId = null;
            $chatId = data_get($message, 'chat.id');
            $text = data_get($message, 'text');
            $isStartCommand = is_string($text)
                && preg_match('/^\/start(?:@[A-Za-z0-9_]+)?(?:\s|$)/u', trim($text)) === 1;

            if (is_string($bot->chat_id)
                && (is_int($chatId) || is_string($chatId))
                && hash_equals($bot->chat_id, (string) $chatId)
                && ! $isStartCommand) {
                $user = $bot->user;

                if ($user !== null) {
                    $importLog = $user->telegramBringImportLogs()->create([
                        'status' => 'received',
                        'telegram_message' => TelegramBringImportLog::summarizeTelegramMessage($message),
                    ]);
                    $importLogId = $importLog->id;

                    $oldestRetainedLogId = $user->telegramBringImportLogs()
                        ->latest('id')
                        ->skip(99)
                        ->value('id');

                    if ($oldestRetainedLogId !== null) {
                        $user->telegramBringImportLogs()->where('id', '<', $oldestRetainedLogId)->delete();
                    }
                }
            }

            if (config('services.telegram_bring.import_sync', false)) {
                try {
                    ImportWhippToBringJob::dispatchSync($message, $bot->id, $importLogId);
                } catch (Throwable) {
                    // The job has logged the failure; acknowledge the webhook to prevent Telegram redelivery.
                }
            } else {
                ImportWhippToBringJob::dispatch($message, $bot->id, $importLogId);
            }
        }

        return response()->noContent();
    }
}
