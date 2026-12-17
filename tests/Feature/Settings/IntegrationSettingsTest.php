<?php

use App\Jobs\ImportWhippToBringJob;
use App\Models\TelegramBot;
use App\Models\User;
use App\Services\BringService;
use App\Services\ShoppingListParserService;
use App\Services\TelegramBotService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

test('stores Bring credentials encrypted and allows a verified list to be selected', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.getbring.com/rest/v2/bringauth' => Http::response([
            'access_token' => 'bring-token',
            'bringListUUID' => 'default-list-uuid',
            'uuid' => 'bring-user-uuid',
            'publicUuid' => 'bring-public-user-uuid',
        ]),
        'api.getbring.com/rest/v2/bringusers/bring-user-uuid/lists' => Http::response([
            'lists' => [
                ['listUuid' => 'bring-list-123', 'name' => 'Einkauf Zuhause'],
            ],
        ]),
    ]);
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test('pages::settings.integrations')
        ->set('bringEmail', 'bring@example.com')
        ->set('bringPassword', 'secret-bring-password')
        ->call('saveBringAccount')
        ->assertHasNoErrors()
        ->call('loadBringLists')
        ->assertHasNoErrors()
        ->assertSee('Einkauf Zuhause')
        ->assertSee('bring-list-123')
        ->set('bringListUuid', 'bring-list-123')
        ->call('saveBringList')
        ->assertHasNoErrors();

    $account = $user->bringAccount()->firstOrFail();
    expect($account->email)->toBe('bring@example.com')
        ->and($account->password)->toBe('secret-bring-password')
        ->and($account->list_uuid)->toBe('bring-list-123');

    expect(DB::table('bring_accounts')->where('id', $account->id)->value('password'))
        ->not->toBe('secret-bring-password');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.getbring.com/rest/v2/bringusers/bring-user-uuid/lists'
        && $request->hasHeader('Authorization', 'Bearer bring-token')
        && $request->hasHeader('X-BRING-USER-UUID', 'bring-user-uuid')
        && $request->hasHeader('X-BRING-CLIENT-SOURCE', 'webApp')
        && $request->hasHeader('X-BRING-COUNTRY', 'DE'));
});

test('does not save a Bring list UUID that is not available to the connected account', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.getbring.com/rest/v2/bringauth' => Http::response([
            'access_token' => 'bring-token',
            'bringListUUID' => 'default-list-uuid',
            'uuid' => 'bring-user-uuid',
            'publicUuid' => 'bring-public-user-uuid',
        ]),
        'api.getbring.com/rest/v2/bringusers/bring-user-uuid/lists' => Http::response([
            'lists' => [
                ['listUuid' => 'owned-list-uuid', 'name' => 'Eigene Liste'],
            ],
        ]),
    ]);
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test('pages::settings.integrations')
        ->set('bringEmail', 'bring@example.com')
        ->set('bringPassword', 'secret-bring-password')
        ->call('saveBringAccount')
        ->set('bringListUuid', 'another-users-list-uuid')
        ->call('saveBringList')
        ->assertHasErrors('bringListUuid');

    expect($user->bringAccount()->firstOrFail()->list_uuid)->toBeNull();
});

test('shows a saved Bring list UUID before the available lists are refreshed', function () {
    $user = User::factory()->create();
    $user->bringAccount()->create([
        'email' => 'bring@example.com',
        'password' => 'secret-bring-password',
        'list_uuid' => 'saved-list-uuid',
    ]);
    $this->actingAs($user);

    Livewire::test('pages::settings.integrations')
        ->assertSee('saved-list-uuid');
});

test('clears the selected Bring list when the account credentials change', function () {
    $user = User::factory()->create();
    $user->bringAccount()->create([
        'email' => 'old-bring@example.com',
        'password' => 'old-secret',
        'list_uuid' => 'old-list-uuid',
    ]);
    $this->actingAs($user);

    Livewire::test('pages::settings.integrations')
        ->set('bringEmail', 'new-bring@example.com')
        ->set('bringPassword', 'new-secret')
        ->call('saveBringAccount')
        ->assertHasNoErrors();

    expect($user->bringAccount()->firstOrFail()->list_uuid)->toBeNull();
});

test('connects a Telegram bot and registers its secret-protected webhook', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bot123456:bot-token/getMe' => Http::response([
            'ok' => true,
            'result' => ['id' => 123456, 'username' => 'whipp_test_bot'],
        ]),
        'api.telegram.org/bot123456:bot-token/setWebhook' => Http::response(['ok' => true]),
    ]);
    config(['app.url' => 'https://whipp.test']);
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test('pages::settings.integrations')
        ->set('telegramBotToken', '123456:bot-token')
        ->call('connectTelegramBot')
        ->assertHasNoErrors();

    $bot = $user->telegramBot()->firstOrFail();
    expect($bot->token)->toBe('123456:bot-token')
        ->and($bot->bot_username)->toBe('whipp_test_bot')
        ->and(DB::table('telegram_bots')->where('id', $bot->id)->value('token'))
        ->not->toBe('123456:bot-token');

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/setWebhook')
        && $request->data()['url'] === route('webhooks.telegram.bring', ['bot_id' => $bot->id])
        && $request->data()['secret_token'] === $bot->webhook_secret
        && $request->data()['allowed_updates'] === ['message', 'edited_message']);
});

test('dispatches only webhooks with the bot-specific secret token', function () {
    Queue::fake();
    $user = User::factory()->create();
    $bot = TelegramBot::factory()->for($user)->create([
        'webhook_secret' => 'user-specific-secret',
    ]);
    $message = ['chat' => ['id' => 67890], 'text' => 'Milch'];

    $this->postJson(route('webhooks.telegram.bring', ['bot_id' => $bot->id]), ['message' => $message], [
        'X-Telegram-Bot-Api-Secret-Token' => 'wrong-secret',
    ])->assertNoContent();

    Queue::assertNothingPushed();

    $this->postJson(route('webhooks.telegram.bring', ['bot_id' => $bot->id]), ['message' => $message], [
        'X-Telegram-Bot-Api-Secret-Token' => 'user-specific-secret',
    ])->assertNoContent();

    Queue::assertPushed(ImportWhippToBringJob::class, fn (ImportWhippToBringJob $job): bool => $job->telegramBotId === $bot->id
        && $job->message === $message);
});

test('links the configured bot to its owner chat using a one-time start code', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bot123456:bot-token/sendMessage' => Http::response(['ok' => true]),
    ]);
    $user = User::factory()->create();
    $bot = TelegramBot::factory()->for($user)->create([
        'token' => '123456:bot-token',
        'webhook_secret' => 'user-specific-secret',
        'link_code_hash' => hash('sha256', 'ONE-TIME-CODE'),
        'link_expires_at' => now()->addMinutes(10),
    ]);

    (new ImportWhippToBringJob([
        'chat' => ['id' => 67890],
        'text' => '/start ONE-TIME-CODE',
    ], $bot->id))->handle(
        app(ShoppingListParserService::class),
        app(BringService::class),
        app(TelegramBotService::class),
    );

    expect($bot->fresh()->chat_id)->toBe('67890')
        ->and($bot->fresh()->link_code_hash)->toBeNull();
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.telegram.org/bot123456:bot-token/sendMessage'
        && $request->data()['chat_id'] === 67890
        && str_contains($request->data()['text'], 'verknüpft'));
});

test('registers all connected Telegram bot webhooks from the Artisan command', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bot123456:bot-token/setWebhook' => Http::response([
            'ok' => true,
            'description' => 'Webhook was set',
        ]),
    ]);
    config(['app.url' => 'https://whipp.test']);
    $user = User::factory()->create();
    $bot = TelegramBot::factory()->for($user)->create([
        'token' => '123456:bot-token',
        'webhook_secret' => 'user-specific-secret',
    ]);

    $exitCode = Artisan::call('telegram:set-webhook');

    expect($exitCode)->toBe(0)
        ->and(Artisan::output())->toContain('Webhook was set');
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/setWebhook')
        && $request->data()['url'] === route('webhooks.telegram.bring', ['bot_id' => $bot->id])
        && $request->data()['secret_token'] === 'user-specific-secret');
});

test('deletes Telegram bot webhooks when the Artisan option is provided', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bot123456:bot-token/deleteWebhook' => Http::response([
            'ok' => true,
            'description' => 'Webhook was deleted',
        ]),
    ]);
    $user = User::factory()->create();
    TelegramBot::factory()->for($user)->create(['token' => '123456:bot-token']);

    $exitCode = Artisan::call('telegram:set-webhook', ['--delete' => true]);

    expect($exitCode)->toBe(0)
        ->and(Artisan::output())->toContain('Webhook was deleted');
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/deleteWebhook'));
});

test('guides users through first-time integration setup', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test('pages::settings.integrations')
        ->assertSee('Einrichtung Schritt für Schritt')
        ->assertSee('@BotFather')
        ->assertSee('/newbot')
        ->assertSee('Chat verknüpfen');
});

test('hides first-time setup guide after all integrations are connected', function () {
    $user = User::factory()->create();
    $user->bringAccount()->create([
        'email' => 'bring@example.com',
        'password' => 'secret-bring-password',
    ]);
    $user->telegramBot()->create([
        'telegram_bot_id' => '123456',
        'bot_username' => 'whipp_test_bot',
        'token' => '123456:bot-token',
        'webhook_secret' => 'user-specific-secret',
        'chat_id' => '67890',
    ]);
    $this->actingAs($user);

    Livewire::test('pages::settings.integrations')
        ->assertDontSee('Einrichtung Schritt für Schritt');
});

test('shows only the signed-in user import logs with escaped Telegram content', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $importLog = $user->telegramBringImportLogs()->create([
        'status' => 'failed',
        'telegram_message' => ['text' => '<script>alert("tracking")</script>'],
        'parsed_items' => [['item' => 'Milch', 'spec' => '2x']],
        'bring_request' => [
            'method' => 'PUT',
            'url' => 'https://api.getbring.com/rest/v2/bringlists/selected-list',
            'payload' => ['changes' => [['itemId' => 'Milch', 'spec' => '2x']]],
        ],
        'bring_responses' => [['status' => 422, 'body' => ['error' => 'list unavailable']]],
        'error' => 'Bring! API returned 422.',
    ]);
    DB::table('telegram_bring_import_logs')
        ->where('id', $importLog->id)
        ->update(['created_at' => '2026-12-17 13:11:20']);
    $otherUser->telegramBringImportLogs()->create([
        'status' => 'succeeded',
        'telegram_message' => ['text' => 'FremdeListe'],
    ]);
    $this->actingAs($user);

    $component = Livewire::test('pages::settings.integrations')
        ->assertSee('Import-Protokoll')
        ->assertSee('Bring!-Antworten')
        ->assertSee('422')
        ->assertSee('17.12.2026 14:11:20')
        ->assertDontSee('FremdeListe');

    expect($component->html())
        ->toContain('&lt;script&gt;')
        ->not->toContain('<script>alert("tracking")</script>');
});
