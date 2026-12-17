<?php

namespace App\Services;

use App\Models\TelegramBot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TelegramBotService
{
    /**
     * @return array{id: string, username: string|null}
     */
    public function getBotInfo(string $token): array
    {
        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->get('https://api.telegram.org/bot'.$token.'/getMe')
            ->throw();

        $botId = $response->json('result.id');
        $username = $response->json('result.username');

        if ($response->json('ok') !== true || (! is_int($botId) && ! is_string($botId))) {
            throw new RuntimeException('Telegram did not return valid bot information.');
        }

        return [
            'id' => (string) $botId,
            'username' => is_string($username) ? $username : null,
        ];
    }

    public function registerWebhook(TelegramBot $bot): string
    {
        return $this->requestBotApi($bot, 'setWebhook', [
            'url' => route('webhooks.telegram.bring', ['bot_id' => $bot->id]),
            'secret_token' => $bot->webhook_secret,
            'allowed_updates' => ['message', 'edited_message'],
        ]);
    }

    public function deleteWebhook(TelegramBot $bot): string
    {
        return $this->requestBotApi($bot, 'deleteWebhook');
    }

    public function sendMessage(TelegramBot $bot, int|string $chatId, string $text): void
    {
        $this->requestBotApi($bot, 'sendMessage', [
            'chat_id' => $chatId,
            'text' => $text,
        ]);
    }

    public function findForWebhook(Request $request): ?TelegramBot
    {
        $botId = filter_var($request->query('bot_id'), FILTER_VALIDATE_INT);
        $secretToken = $request->header('X-Telegram-Bot-Api-Secret-Token');

        if ($botId === false || ! is_string($secretToken) || $secretToken === '') {
            return null;
        }

        $bot = TelegramBot::query()->find($botId);

        if ($bot === null || ! hash_equals($bot->webhook_secret, $secretToken)) {
            return null;
        }

        return $bot;
    }

    public function handleStartCommand(TelegramBot $bot, int|string $chatId, string $text): bool
    {
        if (preg_match('/^\/start(?:@[A-Za-z0-9_]+)?(?:\s+@[A-Za-z0-9_]+)?(?:\s+(\S+))?\s*$/u', trim($text), $matches) !== 1) {
            return false;
        }

        $code = $matches[1] ?? '';
        $linkCodeHash = $bot->link_code_hash;

        if ($code === '' || ! is_string($linkCodeHash) || $bot->link_expires_at === null || $bot->link_expires_at->isPast()) {
            $this->sendMessage($bot, $chatId, 'Bitte erstelle in deinen Whipp-Einstellungen einen neuen Verknüpfungscode und sende /start CODE.');

            return true;
        }

        if (! hash_equals($linkCodeHash, hash('sha256', $code))) {
            $this->sendMessage($bot, $chatId, 'Der Verknüpfungscode ist ungültig oder abgelaufen.');

            return true;
        }

        $bot->forceFill([
            'chat_id' => (string) $chatId,
            'link_code_hash' => null,
            'link_expires_at' => null,
        ])->save();

        $this->sendMessage($bot, $chatId, '✅ Telegram wurde mit deinem Whipp-Konto verknüpft.');

        return true;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function requestBotApi(TelegramBot $bot, string $method, array $payload = []): string
    {
        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->post('https://api.telegram.org/bot'.$bot->token.'/'.$method, $payload)
            ->throw();

        if ($response->json('ok') !== true) {
            throw new RuntimeException('Telegram rejected the '.$method.' request.');
        }

        return $response->body();
    }
}
