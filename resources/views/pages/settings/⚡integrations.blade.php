<?php

use App\Models\TelegramBot;
use App\Models\User;
use App\Services\BringService;
use App\Services\TelegramBotService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Integration settings')] class extends Component {
    public string $bringEmail = '';

    public string $bringPassword = '';

    public string $bringListUuid = '';

    public bool $bringAccountConfigured = false;

    public string $telegramBotToken = '';

    public string $telegramBotUsername = '';

    public bool $telegramChatLinked = false;

    public ?string $telegramLinkCode = null;

    public function mount(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $bringAccount = $user->bringAccount;
        $this->bringAccountConfigured = $bringAccount !== null;
        $this->bringEmail = $bringAccount?->email ?? '';
        $this->bringListUuid = $bringAccount?->list_uuid ?? '';

        $telegramBot = $user->telegramBot;
        $this->telegramBotUsername = $telegramBot?->bot_username ?? '';
        $this->telegramChatLinked = $telegramBot?->chat_id !== null;
    }

    public function saveBringAccount(BringService $bring): void
    {
        $validated = $this->validate([
            'bringEmail' => ['required', 'email', 'max:254'],
            'bringPassword' => ['required', 'string', 'max:4096'],
            'bringListUuid' => ['nullable', 'string', 'max:255'],
        ]);
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $account = $user->bringAccount()->firstOrNew();
        $account->fill([
            'email' => $validated['bringEmail'],
            'password' => $validated['bringPassword'],
            'list_uuid' => $validated['bringListUuid'] ?: null,
        ]);
        $account->user()->associate($user);
        $account->save();
        $bring->invalidateAuthentication($account);

        $this->bringAccountConfigured = true;
        $this->bringPassword = '';

        Flux::toast(variant: 'success', text: __('Bring! account saved.'));
    }

    public function connectTelegramBot(TelegramBotService $telegram): void
    {
        $validated = $this->validate([
            'telegramBotToken' => ['required', 'string', 'max:255'],
        ]);
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        try {
            $botInfo = $telegram->getBotInfo($validated['telegramBotToken']);
        } catch (\Throwable) {
            $this->addError('telegramBotToken', __('Telegram could not verify this bot token.'));

            return;
        }

        $registeredBot = TelegramBot::query()->where('telegram_bot_id', $botInfo['id'])->first();

        if ($registeredBot !== null && $registeredBot->user_id !== $user->id) {
            $this->addError('telegramBotToken', __('This Telegram bot is already connected to another account.'));

            return;
        }

        $bot = $user->telegramBot ?? new TelegramBot;
        $bot->user()->associate($user);
        $bot->fill([
            'telegram_bot_id' => $botInfo['id'],
            'bot_username' => $botInfo['username'],
            'token' => $validated['telegramBotToken'],
            'webhook_secret' => Str::random(40),
            'link_code_hash' => null,
            'link_expires_at' => null,
        ]);
        $bot->save();

        try {
            $telegram->registerWebhook($bot);
        } catch (\Throwable) {
            $this->addError('telegramBotToken', __('The bot was saved, but Telegram could not register its webhook. Please try again.'));

            return;
        }

        $this->telegramBotToken = '';
        $this->telegramBotUsername = $botInfo['username'] ?? '';
        $this->telegramChatLinked = $bot->chat_id !== null;

        Flux::toast(variant: 'success', text: __('Telegram bot connected.'));
    }

    public function createTelegramLinkCode(): void
    {
        $bot = Auth::user()?->telegramBot;

        if ($bot === null) {
            $this->addError('telegramBotToken', __('Connect a Telegram bot before generating a link code.'));

            return;
        }

        $code = Str::upper(Str::random(8));
        $bot->forceFill([
            'link_code_hash' => hash('sha256', $code),
            'link_expires_at' => now()->addMinutes(10),
        ])->save();

        $this->telegramLinkCode = $code;
    }

    public function disconnectTelegramBot(TelegramBotService $telegram): void
    {
        $bot = Auth::user()?->telegramBot;

        if ($bot === null) {
            return;
        }

        try {
            $telegram->deleteWebhook($bot);
        } catch (\Throwable) {
            $this->addError('telegramBotToken', __('Telegram could not remove this bot webhook.'));

            return;
        }

        $bot->delete();
        $this->telegramBotUsername = '';
        $this->telegramChatLinked = false;
        $this->telegramLinkCode = null;

        Flux::toast(variant: 'success', text: __('Telegram bot disconnected.'));
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <x-pages::settings.layout :heading="__('Integrations')" :subheading="__('Connect your personal Bring! account and Telegram bot')">
        <div class="space-y-10">
            <section class="space-y-4">
                <div>
                    <flux:heading size="lg">{{ __('Bring! account') }}</flux:heading>
                    <flux:text>{{ __('Your Bring! credentials are encrypted and used only for your shopping list.') }}</flux:text>
                </div>

                @if ($bringAccountConfigured)
                    <flux:text>{{ __('Connected Bring! email: :email', ['email' => $bringEmail]) }}</flux:text>
                @endif

                <form wire:submit="saveBringAccount" class="space-y-4">
                    <flux:input wire:model="bringEmail" :label="__('Bring! email')" type="email" required autocomplete="email" />
                    <flux:input wire:model="bringPassword" :label="__('Bring! password')" type="password" required autocomplete="new-password" />
                    <flux:input wire:model="bringListUuid" :label="__('List UUID (optional)')" type="text" />

                    <flux:button variant="primary" type="submit">{{ __('Save Bring! account') }}</flux:button>
                </form>
            </section>

            <flux:separator />

            <section class="space-y-4">
                <div>
                    <flux:heading size="lg">{{ __('Telegram bot') }}</flux:heading>
                    <flux:text>{{ __('Connect a bot token from BotFather. The token is encrypted and a private webhook is registered automatically.') }}</flux:text>
                </div>

                @if ($telegramBotUsername !== '')
                    <flux:text>{{ __('Connected bot: @:username', ['username' => $telegramBotUsername]) }}</flux:text>
                    <flux:text>{{ $telegramChatLinked ? __('Telegram chat linked.') : __('Telegram chat not linked yet.') }}</flux:text>

                    <div class="flex flex-wrap gap-3">
                        <flux:button wire:click="createTelegramLinkCode">{{ __('Generate chat link code') }}</flux:button>
                        <flux:button variant="danger" wire:click="disconnectTelegramBot">{{ __('Disconnect bot') }}</flux:button>
                    </div>

                    @if ($telegramLinkCode !== null)
                        <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                            <flux:text>{{ __('Send this command to your bot within 10 minutes:') }}</flux:text>
                            <flux:heading class="mt-2">/start {{ $telegramLinkCode }}</flux:heading>
                        </div>
                    @endif
                @else
                    <form wire:submit="connectTelegramBot" class="space-y-4">
                        <flux:input wire:model="telegramBotToken" :label="__('Telegram bot token')" type="password" required autocomplete="off" />
                        <flux:button variant="primary" type="submit">{{ __('Connect Telegram bot') }}</flux:button>
                    </form>
                @endif
            </section>
        </div>
    </x-pages::settings.layout>
</section>