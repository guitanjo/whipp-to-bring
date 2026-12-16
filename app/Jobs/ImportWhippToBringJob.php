<?php

namespace App\Jobs;

use App\Models\TelegramBot;
use App\Services\BringService;
use App\Services\ShoppingListParserService;
use App\Services\TelegramBotService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class ImportWhippToBringJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $backoff = 10;

    /**
     * @param  array<string, mixed>  $message
     */
    public function __construct(public array $message, public int $telegramBotId) {}

    public function handle(ShoppingListParserService $parser, BringService $bring, TelegramBotService $telegram): void
    {
        $bot = TelegramBot::query()->with('user.bringAccount')->find($this->telegramBotId);
        $chatId = data_get($this->message, 'chat.id');

        if ($bot === null || (! is_int($chatId) && ! is_string($chatId))) {
            return;
        }

        try {
            $text = $this->message['text'] ?? null;

            if (is_string($text) && $telegram->handleStartCommand($bot, $chatId, $text)) {
                return;
            }

            if (! is_string($bot->chat_id) || ! hash_equals($bot->chat_id, (string) $chatId)) {
                return;
            }

            if (is_array($this->message['photo'] ?? null) && $this->message['photo'] !== []) {
                $photos = $this->message['photo'];
                $largestPhoto = end($photos);
                $items = $parser->parseFromTelegramPhoto((string) data_get($largestPhoto, 'file_id', ''), $bot->token);
            } elseif (is_string($this->message['text'] ?? null)) {
                $items = $parser->parseFromText($this->message['text']);
            } else {
                $items = [];
            }

            if ($items === []) {
                $telegram->sendMessage($bot, $chatId, '⚠️ Keine Einkaufsartikel erkannt. Bitte sende Text oder ein Foto einer Einkaufsliste.');

                return;
            }

            $bringAccount = $bot->user->bringAccount;

            if ($bringAccount === null) {
                throw new RuntimeException('Bring! credentials have not been connected for this user.');
            }

            $bring->addBatch($items, $bringAccount);

            $formattedItems = array_map(static function (array $item): string {
                $description = trim($item['spec'].' '.$item['item']);

                return '• '.$description;
            }, $items);

            $telegram->sendMessage(
                $bot,
                $chatId,
                '✅ '.count($items).' Artikel zu Bring! hinzugefügt:'."\n".implode("\n", $formattedItems),
            );
        } catch (Throwable $exception) {
            Log::error('Telegram-to-Bring import failed.', [
                'telegram_bot_id' => $bot->id,
                'exception_class' => $exception::class,
                'error' => str_replace($bot->token, '[redacted]', $exception->getMessage()),
            ]);

            try {
                $telegram->sendMessage($bot, $chatId, '❌ Fehler beim Import in Bring!');
            } catch (Throwable $notificationException) {
                Log::warning('Could not send Telegram import failure notification.', [
                    'telegram_bot_id' => $bot->id,
                    'exception_class' => $notificationException::class,
                    'error' => str_replace($bot->token, '[redacted]', $notificationException->getMessage()),
                ]);
            }

            throw $exception;
        }
    }
}
