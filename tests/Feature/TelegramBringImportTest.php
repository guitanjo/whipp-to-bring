<?php

use App\Jobs\ImportWhippToBringJob;
use App\Models\BringAccount;
use App\Models\TelegramBot;
use App\Models\User;
use App\Services\BringService;
use App\Services\ShoppingListParserService;
use App\Services\TelegramBotService;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

test('ignores a Telegram webhook without its bot-specific secret', function () {
    Queue::fake();
    $user = User::factory()->create();
    $bot = TelegramBot::factory()->for($user)->create(['webhook_secret' => 'allowed-secret']);

    $response = $this->postJson(route('webhooks.telegram.bring', ['bot_id' => $bot->id]), [
        'message' => ['chat' => ['id' => 67890], 'text' => 'Milch'],
    ], [
        'X-Telegram-Bot-Api-Secret-Token' => 'wrong-secret',
    ]);

    $response->assertNoContent();
    Queue::assertNothingPushed();
});

test('dispatches a message to the job for the matching Telegram bot', function () {
    Queue::fake();
    $user = User::factory()->create();
    $bot = TelegramBot::factory()->for($user)->create(['webhook_secret' => 'allowed-secret']);
    $message = [
        'chat' => ['id' => 12345],
        'text' => 'Milch',
    ];

    $response = $this->postJson(route('webhooks.telegram.bring', ['bot_id' => $bot->id]), ['message' => $message], [
        'X-Telegram-Bot-Api-Secret-Token' => 'allowed-secret',
    ]);

    $response->assertNoContent();
    Queue::assertPushed(ImportWhippToBringJob::class, fn (ImportWhippToBringJob $job): bool => $job->message === $message
        && $job->telegramBotId === $bot->id
        && $job->tries === 1);
});

test('stores a linked Telegram message before dispatching it to the queue', function () {
    Queue::fake();
    $user = User::factory()->create();
    $bot = TelegramBot::factory()->for($user)->create([
        'webhook_secret' => 'allowed-secret',
        'chat_id' => '12345',
    ]);
    $message = [
        'message_id' => 42,
        'chat' => ['id' => 12345, 'type' => 'group', 'title' => 'Einkauf'],
        'from' => ['id' => 999, 'username' => 'telegram-user'],
        'text' => 'Milch',
    ];

    $response = $this->postJson(route('webhooks.telegram.bring', ['bot_id' => $bot->id]), ['message' => $message], [
        'X-Telegram-Bot-Api-Secret-Token' => 'allowed-secret',
    ]);

    $response->assertNoContent();
    $importLog = $user->telegramBringImportLogs()->firstOrFail();

    expect($importLog->status)->toBe('received')
        ->and($importLog->telegram_message)->toBe([
            'message_id' => 42,
            'text' => 'Milch',
            'chat_type' => 'group',
            'chat_title' => 'Einkauf',
        ]);
    Queue::assertPushed(ImportWhippToBringJob::class, fn (ImportWhippToBringJob $job): bool => $job->importLogId === $importLog->id);
});

test('processes a Telegram webhook synchronously when configured', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bot123456:bot-token/sendMessage' => Http::response(['ok' => true]),
    ]);
    config([
        'queue.default' => 'database',
        'services.telegram_bring.import_sync' => true,
    ]);
    $user = User::factory()->create();
    $bot = TelegramBot::factory()->for($user)->create([
        'token' => '123456:bot-token',
        'webhook_secret' => 'allowed-secret',
        'link_code_hash' => hash('sha256', 'F6KLNSKJ'),
        'link_expires_at' => now()->addMinutes(10),
    ]);

    $response = $this->postJson(route('webhooks.telegram.bring', ['bot_id' => $bot->id]), [
        'message' => [
            'chat' => ['id' => 12345],
            'text' => '/start @bring_guitan_bot F6KLNSKJ',
        ],
    ], [
        'X-Telegram-Bot-Api-Secret-Token' => 'allowed-secret',
    ]);

    $response->assertNoContent();
    expect($bot->fresh()->chat_id)->toBe('12345')
        ->and($bot->fresh()->link_code_hash)->toBeNull();
});

test('acknowledges a synchronous Telegram webhook after Bring rejects the import', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.getbring.com/rest/v2/bringauth' => Http::response([
            'access_token' => 'bring-token',
            'bringListUUID' => 'selected-list-uuid',
            'uuid' => 'bring-user-uuid',
            'publicUuid' => 'bring-public-user-uuid',
        ]),
        'api.getbring.com/rest/v2/bringlists/*' => Http::response([
            'error' => 'Unsupported Media Type',
        ], 415),
        'api.telegram.org/bot123456:bot-token/sendMessage' => Http::response(['ok' => true]),
    ]);
    config(['services.telegram_bring.import_sync' => true]);
    $user = User::factory()->create();
    $account = BringAccount::factory()->for($user)->create([
        'email' => 'bring@example.com',
        'password' => 'bring-password',
        'list_uuid' => 'selected-list-uuid',
    ]);
    $bot = TelegramBot::factory()->for($user)->create([
        'token' => '123456:bot-token',
        'webhook_secret' => 'allowed-secret',
        'chat_id' => '12345',
    ]);
    Cache::forget('bring_auth_data_v3_'.$account->id);

    $response = $this->postJson(route('webhooks.telegram.bring', ['bot_id' => $bot->id]), [
        'message' => [
            'message_id' => 42,
            'chat' => ['id' => 12345],
            'text' => '/setprivatcy',
        ],
    ], [
        'X-Telegram-Bot-Api-Secret-Token' => 'allowed-secret',
    ]);

    $response->assertNoContent();
    $importLog = $user->telegramBringImportLogs()->firstOrFail();

    expect($importLog->status)->toBe('failed')
        ->and($importLog->bring_responses[0]['status'])->toBe(415);
    Http::assertSentCount(3);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->data()['changes'][0]['itemId'] === '/setprivatcy');
});

test('links a Telegram chat when the start command has a spaced bot mention', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bot123456:bot-token/sendMessage' => Http::response(['ok' => true]),
    ]);
    $user = User::factory()->create();
    $bot = TelegramBot::factory()->for($user)->create([
        'token' => '123456:bot-token',
        'link_code_hash' => hash('sha256', 'F6KLNSKJ'),
        'link_expires_at' => now()->addMinutes(10),
    ]);

    (new ImportWhippToBringJob([
        'chat' => ['id' => 12345],
        'text' => '/start @bring_guitan_bot F6KLNSKJ',
    ], $bot->id))->handle(
        app(ShoppingListParserService::class),
        app(BringService::class),
        app(TelegramBotService::class),
    );

    expect($bot->fresh()->chat_id)->toBe('12345')
        ->and($bot->fresh()->link_code_hash)->toBeNull();
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.telegram.org/bot123456:bot-token/sendMessage'
        && $request->data()['chat_id'] === 12345
        && str_contains($request->data()['text'], 'verknüpft'));
});

test('imports parsed text items and replies to the Telegram chat', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.getbring.com/rest/v2/bringauth' => Http::response([
            'access_token' => 'bring-token',
            'bringListUUID' => 'default-list-uuid',
            'uuid' => 'bring-user-uuid',
            'publicUuid' => 'bring-public-user-uuid',
        ]),
        'api.getbring.com/rest/v2/bringlists/*' => Http::response([]),
        'api.telegram.org/bot123456:bot-token/sendMessage' => Http::response(['ok' => true]),
    ]);
    $user = User::factory()->create();
    $account = BringAccount::factory()->for($user)->create([
        'email' => 'bring@example.com',
        'password' => 'bring-password',
        'list_uuid' => 'selected-list-uuid',
    ]);
    $bot = TelegramBot::factory()->for($user)->create([
        'token' => '123456:bot-token',
        'chat_id' => '12345',
    ]);
    Cache::forget('bring_auth_data_v3_'.$account->id);
    $message = [
        'chat' => ['id' => 12345],
        'text' => "500g Hackfleisch\n2x Milch",
    ];

    (new ImportWhippToBringJob($message, $bot->id))->handle(
        app(ShoppingListParserService::class),
        app(BringService::class),
        app(TelegramBotService::class),
    );

    Http::assertSent(function (Request $request): bool {
        if ($request->method() !== 'PUT' || ! str_ends_with($request->url(), '/bringlists/selected-list-uuid/items')) {
            return false;
        }

        $changes = $request->data()['changes'] ?? [];

        return count($changes) === 2
            && $request->hasHeader('Content-Type', 'application/json')
            && $request->hasHeader('X-BRING-CLIENT', 'android')
            && $request->hasHeader('X-BRING-APPLICATION', 'bring')
            && $request->hasHeader('X-BRING-PUBLIC-USER-UUID', 'bring-public-user-uuid')
            && $request->data()['sender'] === ''
            && $request->hasHeader('X-BRING-USER-UUID', 'bring-user-uuid')
            && $changes[0]['itemId'] === 'Hackfleisch'
            && $changes[0]['spec'] === '500g'
            && $changes[0]['accuracy'] === '0.0'
            && $changes[0]['altitude'] === '0.0'
            && $changes[0]['latitude'] === '0.0'
            && $changes[0]['longitude'] === '0.0'
            && Str::isUuid($changes[0]['uuid'])
            && $changes[0]['operation'] === 'TO_PURCHASE'
            && $changes[1]['itemId'] === 'Milch'
            && $changes[1]['spec'] === '2x'
            && Str::isUuid($changes[1]['uuid'])
            && $changes[1]['operation'] === 'TO_PURCHASE';
    });
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.telegram.org/bot123456:bot-token/sendMessage'
        && $request->data()['chat_id'] === 12345
        && str_contains($request->data()['text'], '2 Artikel zu Bring! hinzugefügt')
        && str_contains($request->data()['text'], '500g Hackfleisch'));

    $importLog = $user->telegramBringImportLogs()->firstOrFail();

    expect($importLog->status)->toBe('succeeded')
        ->and($importLog->telegram_message['text'])->toBe("500g Hackfleisch\n2x Milch")
        ->and($importLog->parsed_items)->toBe([
            ['item' => 'Hackfleisch', 'spec' => '500g'],
            ['item' => 'Milch', 'spec' => '2x'],
        ])
        ->and($importLog->bring_request['url'])->toBe('https://api.getbring.com/rest/v2/bringlists/selected-list-uuid/items')
        ->and($importLog->bring_request['payload']['changes'][0]['itemId'])->toBe('Hackfleisch')
        ->and($importLog->bring_responses[0]['status'])->toBe(200);
});

test('records the Bring API failure and request details for a failed import', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.getbring.com/rest/v2/bringauth' => Http::response([
            'access_token' => 'bring-token',
            'bringListUUID' => 'selected-list-uuid',
            'uuid' => 'bring-user-uuid',
            'publicUuid' => 'bring-public-user-uuid',
        ]),
        'api.getbring.com/rest/v2/bringlists/*' => Http::response([
            'error' => 'list unavailable',
            'access_token' => 'sensitive-response-token',
        ], 422),
        'api.telegram.org/bot123456:bot-token/sendMessage' => Http::response(['ok' => true]),
    ]);
    $user = User::factory()->create();
    $account = BringAccount::factory()->for($user)->create([
        'email' => 'bring@example.com',
        'password' => 'secret-bring-password',
        'list_uuid' => 'selected-list-uuid',
    ]);
    $bot = TelegramBot::factory()->for($user)->create([
        'token' => '123456:bot-token',
        'chat_id' => '12345',
    ]);
    Cache::forget('bring_auth_data_v3_'.$account->id);

    expect(fn () => (new ImportWhippToBringJob([
        'chat' => ['id' => 12345],
        'text' => 'Milch',
    ], $bot->id))->handle(
        app(ShoppingListParserService::class),
        app(BringService::class),
        app(TelegramBotService::class),
    ))->toThrow(RequestException::class);

    $importLog = $user->telegramBringImportLogs()->firstOrFail();

    expect($importLog->status)->toBe('failed')
        ->and($importLog->bring_request['payload']['changes'][0]['itemId'])->toBe('Milch')
        ->and($importLog->bring_responses[0]['status'])->toBe(422)
        ->and($importLog->bring_responses[0]['body']['error'])->toBe('list unavailable')
        ->and($importLog->bring_responses[0]['body']['access_token'])->toBe('[redacted]')
        ->and($importLog->error)->not->toContain('secret-bring-password')
        ->and($importLog->error)->not->toContain('123456:bot-token');
});

test('refreshes Bring authentication once after an unauthorized batch response', function () {
    Http::preventStrayRequests();
    $authRequests = 0;
    $batchRequests = 0;
    Http::fake([
        'api.getbring.com/rest/v2/bringauth' => function (Request $request) use (&$authRequests) {
            $authRequests++;

            return Http::response([
                'access_token' => 'bring-token-'.$authRequests,
                'bringListUUID' => 'list-uuid',
                'uuid' => 'bring-user-uuid',
                'publicUuid' => 'bring-public-user-uuid',
            ]);
        },
        'api.getbring.com/rest/v2/bringlists/*' => function (Request $request) use (&$batchRequests) {
            $batchRequests++;

            return Http::response([], $batchRequests === 1 ? 401 : 200);
        },
    ]);
    $user = User::factory()->create();
    $account = BringAccount::factory()->for($user)->create([
        'email' => 'bring@example.com',
        'password' => 'bring-password',
    ]);
    Cache::forget('bring_auth_data_v3_'.$account->id);

    app(BringService::class)->addBatch([
        ['item' => 'Milch', 'spec' => '2x'],
    ], $account);

    expect($authRequests)->toBe(2)->and($batchRequests)->toBe(2);
});

test('notifies the linked Telegram chat when no shopping list items are recognized', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bot123456:bot-token/sendMessage' => Http::response(['ok' => true]),
    ]);
    $user = User::factory()->create();
    $bot = TelegramBot::factory()->for($user)->create([
        'token' => '123456:bot-token',
        'chat_id' => '12345',
    ]);

    (new ImportWhippToBringJob([
        'chat' => ['id' => 12345],
        'text' => 'Einkaufsliste',
    ], $bot->id))->handle(
        app(ShoppingListParserService::class),
        app(BringService::class),
        app(TelegramBotService::class),
    );

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/sendMessage')
        && str_contains($request->data()['text'], 'Keine Einkaufsartikel erkannt'));
});

test('imports items extracted from a Telegram photo', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bot123456:bot-token/getFile*' => Http::response([
            'ok' => true,
            'result' => ['file_path' => 'photos/list.jpg'],
        ]),
        'api.telegram.org/file/bot123456:bot-token/photos/list.jpg' => Http::response('image-bytes', 200, ['Content-Type' => 'image/jpeg']),
        'generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent*' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [['text' => '[{"item":"Tomaten","spec":"500 g"}]']],
                ],
            ]],
        ]),
        'api.getbring.com/rest/v2/bringauth' => Http::response([
            'access_token' => 'bring-token',
            'bringListUUID' => 'list-uuid',
            'uuid' => 'bring-user-uuid',
            'publicUuid' => 'bring-public-user-uuid',
        ]),
        'api.getbring.com/rest/v2/bringlists/*' => Http::response([]),
        'api.telegram.org/bot123456:bot-token/sendMessage' => Http::response(['ok' => true]),
    ]);
    config([
        'services.gemini.api_key' => 'gemini-key',
    ]);
    $user = User::factory()->create();
    BringAccount::factory()->for($user)->create([
        'email' => 'bring@example.com',
        'password' => 'bring-password',
        'list_uuid' => null,
    ]);
    $bot = TelegramBot::factory()->for($user)->create([
        'token' => '123456:bot-token',
        'chat_id' => '12345',
    ]);

    (new ImportWhippToBringJob([
        'chat' => ['id' => 12345],
        'photo' => [
            ['file_id' => 'small-photo'],
            ['file_id' => 'large-photo'],
        ],
    ], $bot->id))->handle(
        app(ShoppingListParserService::class),
        app(BringService::class),
        app(TelegramBotService::class),
    );

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/getFile')
        && $request->url() === 'https://api.telegram.org/bot123456:bot-token/getFile?file_id=large-photo');
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'generateContent')
        && $request->data()['generationConfig']['responseMimeType'] === 'application/json'
        && $request->data()['contents'][0]['parts'][0]['inlineData']['mimeType'] === 'image/jpeg');
    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->data()['changes'][0]['itemId'] === 'Tomaten'
        && $request->data()['changes'][0]['spec'] === '500 g');
});

test('parses list quantities, removes headers, and combines matching items', function () {
    $items = app(ShoppingListParserService::class)->parseFromText(<<<'TEXT'
    Einkaufsliste
    - 500g Hackfleisch
    * 2x Milch
    • 1,5 l Wasser
    [ ] Äpfel (1 kg)
    3 Bananen
    Brot
    500g Hackfleisch
    1 kg Reis
    500 g Reis
    TEXT);

    expect($items)->toBe([
        ['item' => 'Hackfleisch', 'spec' => '1000g'],
        ['item' => 'Milch', 'spec' => '2x'],
        ['item' => 'Wasser', 'spec' => '1,5 l'],
        ['item' => 'Äpfel', 'spec' => '1 kg'],
        ['item' => 'Bananen', 'spec' => '3'],
        ['item' => 'Brot', 'spec' => ''],
        ['item' => 'Reis', 'spec' => '1 kg'],
        ['item' => 'Reis', 'spec' => '500 g'],
    ]);
});

test('parses a formatted Whipp shopping list without importing its headings or footer', function () {
    $items = app(ShoppingListParserService::class)->parseFromText(<<<'TEXT'
    🛒 Einkaufsliste · 21. – 27. Dez
    Aldi Süd · 33 Artikel

    🥦 OBST & GEMÜSE
    • Babyspinat — 500g
    • Brokkoli — 1½
    • Cherrytomaten — 500g
    • Ingwer — 25g
    • Koriander, frisch — 25g
    • Lauchzwiebeln — 5
    • Limette — 2½
    • Mungobohnensprossen — 250g
    • Möhren — 2½
    • Paprika rot — 5
    • Petersilie, glatt — 25g
    • Rote Zwiebel — 2½
    • Tomaten — 5
    • Zitrone — 4
    • Zucchini — 2½
    • Zwiebel — 2½

    🐟 FLEISCH & FISCH
    • Hähnchenbrustfilet — 1,5kg

    🧀 KÜHLREGAL
    • Cheddar — 150g
    • Crème fraîche — 200g
    • Eier — 10
    • Mozzarella — 250g
    • Parmesan (Hartkäse; Grana Padano geht auch) — 140g
    • Schmand (24 %) — 150g

    🥖 BROT & BACKWAREN
    • Mais-Tortillas — 20

    🥫 VORRAT
    • Fusilli — 450g
    • Gehackte Tomaten (Dose) — 1kg
    • Hörnchennudeln — 380g
    • Kritharaki (Orzo) — 400g
    • Mie-Nudeln — 380g
    • Pesto Genovese (Basilikum-Pesto) — 150g
    • Tomatenmark — 40g

    🧊 TIEFKÜHL
    • Erbsen (TK) — 380g

    🧂 GRUNDVORRAT
    • Sojasauce

    Rezeptkosten: 59,21 € von 60 €
    Geplant mit Whipp
    TEXT);

    expect($items)->toBe([
        ['item' => 'Babyspinat', 'spec' => '500g'],
        ['item' => 'Brokkoli', 'spec' => '1½'],
        ['item' => 'Cherrytomaten', 'spec' => '500g'],
        ['item' => 'Ingwer', 'spec' => '25g'],
        ['item' => 'Koriander, frisch', 'spec' => '25g'],
        ['item' => 'Lauchzwiebeln', 'spec' => '5'],
        ['item' => 'Limette', 'spec' => '2½'],
        ['item' => 'Mungobohnensprossen', 'spec' => '250g'],
        ['item' => 'Möhren', 'spec' => '2½'],
        ['item' => 'Paprika rot', 'spec' => '5'],
        ['item' => 'Petersilie, glatt', 'spec' => '25g'],
        ['item' => 'Rote Zwiebel', 'spec' => '2½'],
        ['item' => 'Tomaten', 'spec' => '5'],
        ['item' => 'Zitrone', 'spec' => '4'],
        ['item' => 'Zucchini', 'spec' => '2½'],
        ['item' => 'Zwiebel', 'spec' => '2½'],
        ['item' => 'Hähnchenbrustfilet', 'spec' => '1,5kg'],
        ['item' => 'Cheddar', 'spec' => '150g'],
        ['item' => 'Crème fraîche', 'spec' => '200g'],
        ['item' => 'Eier', 'spec' => '10'],
        ['item' => 'Mozzarella', 'spec' => '250g'],
        ['item' => 'Parmesan (Hartkäse; Grana Padano geht auch)', 'spec' => '140g'],
        ['item' => 'Schmand (24 %)', 'spec' => '150g'],
        ['item' => 'Mais-Tortillas', 'spec' => '20'],
        ['item' => 'Fusilli', 'spec' => '450g'],
        ['item' => 'Gehackte Tomaten (Dose)', 'spec' => '1kg'],
        ['item' => 'Hörnchennudeln', 'spec' => '380g'],
        ['item' => 'Kritharaki (Orzo)', 'spec' => '400g'],
        ['item' => 'Mie-Nudeln', 'spec' => '380g'],
        ['item' => 'Pesto Genovese (Basilikum-Pesto)', 'spec' => '150g'],
        ['item' => 'Tomatenmark', 'spec' => '40g'],
        ['item' => 'Erbsen (TK)', 'spec' => '380g'],
        ['item' => 'Sojasauce', 'spec' => ''],
    ]);
});
