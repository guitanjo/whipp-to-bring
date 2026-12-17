<?php

use App\Models\TelegramBot;
use App\Models\TelegramBringImportLog;
use App\Models\User;
use App\Services\BringService;
use App\Services\TelegramBotService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Integrationen')] class extends Component {
    public string $bringEmail = '';

    public string $bringPassword = '';

    public string $bringListUuid = '';

    public bool $bringAccountConfigured = false;

    /** @var array<int, array{list_uuid: string, name: string}> */
    public array $bringLists = [];

    public bool $bringListsLoaded = false;

    /** @var array<int, array<string, mixed>> */
    public array $importLogs = [];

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
        $this->refreshImportLogs();
    }

    public function saveBringAccount(BringService $bring): void
    {
        $validated = $this->validate([
            'bringEmail' => ['required', 'email', 'max:254'],
            'bringPassword' => ['required', 'string', 'max:4096'],
        ]);
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $account = $user->bringAccount()->firstOrNew();
        $credentialsChanged = ! $account->exists
            || $account->email !== $validated['bringEmail']
            || $account->password !== $validated['bringPassword'];
        $account->fill([
            'email' => $validated['bringEmail'],
            'password' => $validated['bringPassword'],
        ]);

        if ($credentialsChanged) {
            $account->list_uuid = null;
        }

        $account->user()->associate($user);
        $account->save();
        $bring->invalidateAuthentication($account);

        $this->bringAccountConfigured = true;
        $this->bringPassword = '';
        $this->bringListUuid = $account->list_uuid ?? '';
        $this->bringLists = [];
        $this->bringListsLoaded = false;

        Flux::toast(variant: 'success', text: __('Bring!-Konto gespeichert.'));
    }

    public function loadBringLists(BringService $bring): void
    {
        $account = Auth::user()?->bringAccount()->first();

        if ($account === null) {
            $this->addError('bringListUuid', __('Speichere zuerst dein Bring!-Konto.'));

            return;
        }

        try {
            $this->bringLists = $bring->getLists($account);
            $this->bringListsLoaded = true;
        } catch (\Throwable) {
            $this->bringLists = [];
            $this->bringListsLoaded = false;
            $this->addError('bringListUuid', __('Bring!-Listen konnten nicht abgerufen werden. Prüfe deine Zugangsdaten und versuche es erneut.'));
        }
    }

    public function saveBringList(BringService $bring): void
    {
        $validated = $this->validate([
            'bringListUuid' => ['nullable', 'string', 'max:255'],
        ]);
        $user = Auth::user();

        if (! $user instanceof User || ($account = $user->bringAccount()->first()) === null) {
            $this->addError('bringListUuid', __('Verbinde zuerst dein Bring!-Konto.'));

            return;
        }

        $listUuid = $validated['bringListUuid'] ?: null;

        if ($listUuid !== null) {
            try {
                $this->bringLists = $bring->getLists($account);
                $this->bringListsLoaded = true;
            } catch (\Throwable) {
                $this->bringLists = [];
                $this->bringListsLoaded = false;
                $this->addError('bringListUuid', __('Bring!-Listen konnten nicht abgerufen werden. Prüfe deine Zugangsdaten und versuche es erneut.'));

                return;
            }

            if (! in_array($listUuid, array_column($this->bringLists, 'list_uuid'), true)) {
                $this->addError('bringListUuid', __('Diese Bring!-Liste ist für dein Konto nicht verfügbar. Lade die Listen erneut.'));

                return;
            }
        }

        $account->forceFill(['list_uuid' => $listUuid])->save();
        $bring->invalidateAuthentication($account);
        $this->bringListUuid = $listUuid ?? '';

        Flux::toast(variant: 'success', text: __('Bring!-Zielliste gespeichert.'));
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
            $this->addError('telegramBotToken', __('Telegram konnte dieses Bot-Token nicht prüfen.'));

            return;
        }

        $registeredBot = TelegramBot::query()->where('telegram_bot_id', $botInfo['id'])->first();

        if ($registeredBot !== null && $registeredBot->user_id !== $user->id) {
            $this->addError('telegramBotToken', __('Dieser Telegram-Bot ist bereits mit einem anderen Konto verbunden.'));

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
            $this->addError('telegramBotToken', __('Der Bot wurde gespeichert, aber Telegram konnte die Verbindung nicht einrichten. Bitte versuche es erneut.'));

            return;
        }

        $this->telegramBotToken = '';
        $this->telegramBotUsername = $botInfo['username'] ?? '';
        $this->telegramChatLinked = $bot->chat_id !== null;

        Flux::toast(variant: 'success', text: __('Telegram-Bot verbunden.'));
    }

    public function createTelegramLinkCode(): void
    {
        $bot = Auth::user()?->telegramBot;

        if ($bot === null) {
            $this->addError('telegramBotToken', __('Verbinde zuerst einen Telegram-Bot, bevor du einen Verknüpfungscode erstellst.'));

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
            $this->addError('telegramBotToken', __('Telegram konnte die Verbindung des Bots nicht entfernen.'));

            return;
        }

        $bot->delete();
        $this->telegramBotUsername = '';
        $this->telegramChatLinked = false;
        $this->telegramLinkCode = null;

        Flux::toast(variant: 'success', text: __('Telegram-Bot getrennt.'));
    }

    public function refreshImportLogs(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            $this->importLogs = [];

            return;
        }

        $this->importLogs = $user->telegramBringImportLogs()
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(static fn (TelegramBringImportLog $log): array => [
                'created_at' => $log->created_at?->copy()->timezone('Europe/Berlin')->format('d.m.Y H:i:s') ?? '',
                'status' => $log->status,
                'telegram_message' => $log->telegram_message,
                'parsed_items' => $log->parsed_items,
                'bring_request' => $log->bring_request,
                'bring_responses' => $log->bring_responses,
                'error' => $log->error,
            ])
            ->all();
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <x-pages::settings.layout :heading="__('Integrationen')" :subheading="__('Verbinde dein Bring!-Konto und deinen persönlichen Telegram-Bot.')">
        <div class="space-y-10">
            @if (! $bringAccountConfigured || $telegramBotUsername === '' || ! $telegramChatLinked)
                <section aria-labelledby="integration-setup-heading" class="space-y-5 rounded-2xl border border-sky-200 bg-sky-50/80 p-5 dark:border-sky-900 dark:bg-sky-950/30">
                    <div class="space-y-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-sky-700 dark:text-sky-300">{{ __('Ersteinrichtung') }}</p>
                        <flux:heading id="integration-setup-heading" size="lg">{{ __('Einrichtung Schritt für Schritt') }}</flux:heading>
                        <flux:text>{{ __('Du brauchst keine technischen Kenntnisse. Folge einfach diesen drei Schritten; deine Zugangsdaten bleiben geschützt.') }}</flux:text>
                    </div>

                    <ol class="space-y-5">
                        <li class="flex items-start gap-3">
                            <span @class([
                                'flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                                'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300' => $bringAccountConfigured,
                                'bg-sky-100 text-sky-700 dark:bg-sky-900/50 dark:text-sky-300' => ! $bringAccountConfigured,
                            ])>{{ $bringAccountConfigured ? '✓' : '1' }}</span>
                            <div class="min-w-0 space-y-1">
                                <h3 class="font-semibold text-slate-900 dark:text-slate-100">{{ __('Bring!-Konto verbinden') }}</h3>
                                <p class="text-sm leading-6 text-slate-600 dark:text-zinc-300">{{ __('Nutze dieselbe E-Mail-Adresse und dasselbe Passwort, mit denen du dich bei Bring! anmeldest. Deine Zielliste kannst du nach dem Speichern auswählen.') }}</p>
                                <a href="#bring-account" class="inline-flex text-sm font-semibold text-sky-700 underline decoration-sky-300 underline-offset-4 hover:text-sky-900 dark:text-sky-300 dark:hover:text-sky-200">{{ __('Zu den Bring!-Feldern') }}</a>
                            </div>
                        </li>

                        <li class="flex items-start gap-3">
                            <span @class([
                                'flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                                'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300' => $telegramBotUsername !== '',
                                'bg-sky-100 text-sky-700 dark:bg-sky-900/50 dark:text-sky-300' => $telegramBotUsername === '',
                            ])>{{ $telegramBotUsername !== '' ? '✓' : '2' }}</span>
                            <div class="min-w-0 space-y-1">
                                <h3 class="font-semibold text-slate-900 dark:text-slate-100">{{ __('Telegram-Bot erstellen') }}</h3>
                                <p class="text-sm leading-6 text-slate-600 dark:text-zinc-300">{{ __('Öffne in Telegram') }} <code class="rounded bg-white px-1.5 py-0.5 text-slate-800 dark:bg-zinc-800 dark:text-zinc-100">{{ '@BotFather' }}</code>{{ __(', sende') }} <code class="rounded bg-white px-1.5 py-0.5 text-slate-800 dark:bg-zinc-800 dark:text-zinc-100">/newbot</code>{{ __(', gib deinem Bot einen Namen und einen Benutzernamen, der auf „bot“ endet. Kopiere das Token und trage es hier ein. Teile das Token mit niemandem.') }}</p>
                                <div class="flex flex-wrap gap-3 pt-1">
                                    <a href="https://t.me/BotFather" target="_blank" rel="noopener noreferrer" class="inline-flex text-sm font-semibold text-sky-700 underline decoration-sky-300 underline-offset-4 hover:text-sky-900 dark:text-sky-300 dark:hover:text-sky-200">{{ __('BotFather in Telegram öffnen') }}</a>
                                    <a href="#telegram-bot" class="inline-flex text-sm font-semibold text-sky-700 underline decoration-sky-300 underline-offset-4 hover:text-sky-900 dark:text-sky-300 dark:hover:text-sky-200">{{ __('Zum Token-Feld') }}</a>
                                </div>
                            </div>
                        </li>

                        <li class="flex items-start gap-3">
                            <span @class([
                                'flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                                'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300' => $telegramChatLinked,
                                'bg-sky-100 text-sky-700 dark:bg-sky-900/50 dark:text-sky-300' => ! $telegramChatLinked,
                            ])>{{ $telegramChatLinked ? '✓' : '3' }}</span>
                            <div class="min-w-0 space-y-1">
                                <h3 class="font-semibold text-slate-900 dark:text-slate-100">{{ __('Chat verknüpfen') }}</h3>
                                @if ($telegramBotUsername !== '')
                                    <p class="text-sm leading-6 text-slate-600 dark:text-zinc-300">{{ __('Erstelle unten einen Verknüpfungscode und sende den Befehl innerhalb von 10 Minuten in dem Chat, den du verwenden möchtest – privat an den Bot oder in die Gruppe. Es kann jeweils nur ein Chat verknüpft sein; ein neuer Code im anderen Chat wechselt die Verknüpfung.') }}</p>
                                    <a href="#telegram-linking" class="inline-flex text-sm font-semibold text-sky-700 underline decoration-sky-300 underline-offset-4 hover:text-sky-900 dark:text-sky-300 dark:hover:text-sky-200">{{ __('Zum Verknüpfungscode') }}</a>
                                @else
                                    <p class="text-sm leading-6 text-slate-600 dark:text-zinc-300">{{ __('Sobald dein Bot verbunden ist, kannst du einen persönlichen Code erzeugen und damit deinen Telegram-Chat verknüpfen.') }}</p>
                                @endif
                            </div>
                        </li>
                    </ol>
                </section>
            @endif

            <section id="bring-account" class="scroll-mt-6 space-y-4">
                <div>
                    <flux:heading size="lg">{{ __('Bring!-Konto') }}</flux:heading>
                    <flux:text>{{ __('Deine Bring!-Zugangsdaten werden verschlüsselt gespeichert und nur für deine Einkaufsliste verwendet.') }}</flux:text>
                </div>

                @if ($bringAccountConfigured)
                    <flux:text>{{ __('Verbundenes Bring!-Konto: :email', ['email' => $bringEmail]) }}</flux:text>
                @endif

                <form wire:submit="saveBringAccount" class="space-y-4">
                    <flux:input wire:model="bringEmail" :label="__('E-Mail-Adresse deines Bring!-Kontos')" type="email" required autocomplete="email" />
                    <flux:input wire:model="bringPassword" :label="__('Passwort deines Bring!-Kontos')" type="password" required autocomplete="new-password" />

                    <flux:button variant="primary" type="submit">{{ __('Bring!-Konto speichern') }}</flux:button>
                </form>

                @if ($bringAccountConfigured)
                    <div class="space-y-3">
                        <label for="bring-list-uuid" class="block space-y-2">
                            <span class="text-sm font-medium text-zinc-800 dark:text-white">{{ __('Zielliste für Telegram-Importe') }}</span>
                            <select id="bring-list-uuid" wire:model="bringListUuid" class="block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 shadow-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
                                <option value="">{{ __('Standardliste aus deinem Bring!-Konto') }}</option>
                                @if ($bringListUuid !== '' && ! in_array($bringListUuid, array_column($bringLists, 'list_uuid'), true))
                                    <option value="{{ $bringListUuid }}">{{ __('Gespeicherte Zielliste') }} — {{ $bringListUuid }}</option>
                                @endif
                                @foreach ($bringLists as $list)
                                    <option value="{{ $list['list_uuid'] }}">{{ $list['name'] }} — {{ $list['list_uuid'] }}</option>
                                @endforeach
                            </select>
                        </label>

                        <div class="flex flex-wrap gap-3">
                            <flux:button wire:click="loadBringLists">{{ __('Listen abrufen') }}</flux:button>
                            <flux:button variant="primary" wire:click="saveBringList">{{ __('Zielliste speichern') }}</flux:button>
                        </div>

                        @error('bringListUuid')
                            <flux:text>{{ $message }}</flux:text>
                        @enderror

                        @if ($bringListsLoaded && $bringLists === [])
                            <flux:text>{{ __('Für dieses Bring!-Konto wurden keine Listen gefunden.') }}</flux:text>
                        @endif
                    </div>
                @endif
            </section>

            <flux:separator />

            <section id="telegram-bot" class="scroll-mt-6 space-y-4">
                <div>
                    <flux:heading size="lg">{{ __('Telegram-Bot') }}</flux:heading>
                    <flux:text>{{ __('Verbinde hier den Bot, den du mit BotFather erstellt hast. Das Token wird verschlüsselt gespeichert und die Verbindung automatisch eingerichtet.') }}</flux:text>
                </div>

                @if ($telegramBotUsername !== '')
                    <flux:text>{{ __('Verbunden: @:username', ['username' => $telegramBotUsername]) }}</flux:text>
                    <flux:text>{{ $telegramChatLinked ? __('Dein Telegram-Chat ist verknüpft.') : __('Dein Telegram-Chat ist noch nicht verknüpft.') }}</flux:text>

                    <div id="telegram-linking" class="flex scroll-mt-6 flex-wrap gap-3">
                        <flux:button wire:click="createTelegramLinkCode">{{ __('Verknüpfungscode erstellen') }}</flux:button>
                        <flux:button variant="danger" wire:click="disconnectTelegramBot">{{ __('Bot trennen') }}</flux:button>
                    </div>

                    @if ($telegramLinkCode !== null)
                        <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                            <flux:text>{{ __('Sende innerhalb von 10 Minuten diesen Befehl im Chat, den du mit Bring! verbinden möchtest:') }}</flux:text>
                            <flux:heading class="mt-2">/start@{{ $telegramBotUsername }} {{ $telegramLinkCode }}</flux:heading>
                            <flux:text class="mt-3">{{ __('Für normale Gruppennachrichten (nicht nur Befehle) stelle in BotFather mit /setprivacy den Datenschutz für deinen Bot auf Disable. Falls Telegram danach keine Gruppennachrichten sendet, entferne den Bot aus der Gruppe und füge ihn erneut hinzu.') }}</flux:text>
                            <a href="https://t.me/{{ $telegramBotUsername }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex text-sm font-semibold text-sky-700 underline decoration-sky-300 underline-offset-4 hover:text-sky-900 dark:text-sky-300 dark:hover:text-sky-200">{{ __('Deinen Bot in Telegram öffnen') }}</a>
                        </div>
                    @endif
                @else
                    <form wire:submit="connectTelegramBot" class="space-y-4">
                        <flux:input wire:model="telegramBotToken" :label="__('Telegram-Bot-Token')" type="password" required autocomplete="off" />
                        <flux:button variant="primary" type="submit">{{ __('Telegram-Bot verbinden') }}</flux:button>
                    </form>
                @endif
            </section>

            <flux:separator />

            <section id="import-logs" class="scroll-mt-6 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <flux:heading size="lg">{{ __('Import-Protokoll') }}</flux:heading>
                        <flux:text>{{ __('Hier siehst du die letzten 20 Telegram-Eingänge und die dazugehörigen Anfragen und Antworten der Bring!-API. Bleibt ein Eintrag auf „Empfangen“, wird er wahrscheinlich noch nicht von einem Queue-Worker verarbeitet. Zugangsdaten werden nicht protokolliert.') }}</flux:text>
                    </div>
                    <flux:button wire:click="refreshImportLogs">{{ __('Protokoll aktualisieren') }}</flux:button>
                </div>

                @if ($importLogs === [])
                    <flux:text>{{ __('Noch keine Telegram-Importe protokolliert.') }}</flux:text>
                @else
                    <div class="space-y-3">
                        @foreach ($importLogs as $importLog)
                            <details class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                                <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-3 font-medium">
                                    <span>{{ $importLog['created_at'] }}</span>
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200' => $importLog['status'] === 'succeeded',
                                        'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-200' => $importLog['status'] === 'failed',
                                        'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200' => $importLog['status'] === 'no_items',
                                        'bg-sky-100 text-sky-800 dark:bg-sky-900/50 dark:text-sky-200' => in_array($importLog['status'], ['received', 'parsed'], true),
                                    ])>{{ match ($importLog['status']) {
                                        'succeeded' => __('Erfolgreich'),
                                        'failed' => __('Fehlgeschlagen'),
                                        'no_items' => __('Keine Artikel erkannt'),
                                        'parsed' => __('Artikel erkannt'),
                                        'received' => __('Empfangen'),
                                        default => $importLog['status'],
                                    } }}</span>
                                </summary>

                                <div class="mt-4 space-y-4">
                                    <div>
                                        <h4 class="text-sm font-semibold">{{ __('Telegram-Eingang') }}</h4>
                                        <pre class="mt-2 overflow-x-auto rounded-lg bg-zinc-50 p-3 text-xs dark:bg-zinc-900">{{ json_encode($importLog['telegram_message'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </div>

                                    <div>
                                        <h4 class="text-sm font-semibold">{{ __('Erkannte Artikel') }}</h4>
                                        <pre class="mt-2 overflow-x-auto rounded-lg bg-zinc-50 p-3 text-xs dark:bg-zinc-900">{{ json_encode($importLog['parsed_items'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </div>

                                    <div>
                                        <h4 class="text-sm font-semibold">{{ __('Bring!-Anfrage') }}</h4>
                                        @if ($importLog['bring_request'] !== null)
                                            <p class="mt-2 break-all text-xs">{{ $importLog['bring_request']['method'] }} {{ $importLog['bring_request']['url'] }}</p>
                                            <pre class="mt-2 overflow-x-auto rounded-lg bg-zinc-50 p-3 text-xs dark:bg-zinc-900">{{ json_encode($importLog['bring_request']['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                        @else
                                            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">{{ __('Es wurde noch keine Anfrage an die Bring!-Listen-API gesendet.') }}</p>
                                        @endif
                                    </div>

                                    <div>
                                        <h4 class="text-sm font-semibold">{{ __('Bring!-Antworten') }}</h4>
                                        @forelse ($importLog['bring_responses'] ?? [] as $bringResponse)
                                            <p class="mt-2 text-xs font-semibold">{{ __('HTTP-Status: :status', ['status' => $bringResponse['status']]) }}</p>
                                            <pre class="mt-2 overflow-x-auto rounded-lg bg-zinc-50 p-3 text-xs dark:bg-zinc-900">{{ json_encode($bringResponse['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                        @empty
                                            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">{{ __('Noch keine Bring!-Antwort protokolliert.') }}</p>
                                        @endforelse
                                    </div>

                                    @if ($importLog['error'] !== null)
                                        <div>
                                            <h4 class="text-sm font-semibold text-red-700 dark:text-red-300">{{ __('Fehler') }}</h4>
                                            <pre class="mt-2 overflow-x-auto rounded-lg bg-red-50 p-3 text-xs text-red-900 dark:bg-red-950/40 dark:text-red-100">{{ $importLog['error'] }}</pre>
                                        </div>
                                    @endif
                                </div>
                            </details>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </x-pages::settings.layout>
</section>