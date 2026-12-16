<?php

namespace App\Console\Commands;

use App\Models\TelegramBot;
use App\Services\TelegramBotService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('telegram:set-webhook {--delete : Entfernt den Webhook}')]
#[Description('Registriert oder entfernt den Telegram Bring!-Webhook')]
class TelegramSetWebhookCommand extends Command
{
    public function handle(TelegramBotService $telegram): int
    {
        $bots = TelegramBot::query()->get();

        if ($bots->isEmpty()) {
            $this->comment('No Telegram bots are connected.');

            return self::SUCCESS;
        }

        $failed = false;

        foreach ($bots as $bot) {
            try {
                $response = $this->option('delete')
                    ? $telegram->deleteWebhook($bot)
                    : $telegram->registerWebhook($bot);

                $this->line($response);
            } catch (Throwable) {
                $this->error('Could not update the webhook for Telegram bot '.$bot->id.'.');
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
