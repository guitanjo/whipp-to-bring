<?php

namespace App\Services;

use App\Models\BringAccount;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class BringService
{
    public const BASE_URL = 'https://api.getbring.com/rest/v2';

    public const API_KEY = 'cof4Og6D8sq6gW0CuWcFi';

    /**
     * @return array{access_token: string, list_uuid: string}
     */
    public function authenticate(BringAccount $account): array
    {
        return Cache::remember($this->authCacheKey($account), now()->addHours(12), function () use ($account): array {
            $response = Http::asForm()
                ->connectTimeout(3)
                ->timeout(10)
                ->withHeaders(['X-BRING-API-KEY' => self::API_KEY])
                ->post(self::BASE_URL.'/bringauth', [
                    'email' => $account->email,
                    'password' => $account->password,
                ])
                ->throw();

            $accessToken = $response->json('access_token');
            $listUuid = $account->list_uuid ?: $response->json('bringListUUID');

            if (! is_string($accessToken) || $accessToken === '' || ! is_string($listUuid) || $listUuid === '') {
                throw new RuntimeException('Bring! authentication response is missing credentials or a list UUID.');
            }

            return [
                'access_token' => $accessToken,
                'list_uuid' => $listUuid,
            ];
        });
    }

    /**
     * @param  array<int, array{item: string, spec?: string}>  $items
     */
    public function addBatch(array $items, BringAccount $account): void
    {
        $mappedItems = array_map(static fn (array $item): array => [
            'itemId' => $item['item'],
            'spec' => $item['spec'] ?? '',
            'uuid' => (string) Str::uuid(),
            'operation' => 'TO_PURCHASE',
        ], $items);

        $authData = $this->authenticate($account);
        $response = $this->sendBatch($authData, $mappedItems);

        if ($response->unauthorized()) {
            $this->invalidateAuthentication($account);
            $authData = $this->authenticate($account);
            $response = $this->sendBatch($authData, $mappedItems);
        }

        $response->throw();
    }

    public function invalidateAuthentication(BringAccount $account): void
    {
        Cache::forget($this->authCacheKey($account));
    }

    /**
     * @param  array{access_token: string, list_uuid: string}  $authData
     * @param  array<int, array{itemId: string, spec: string, uuid: string, operation: string}>  $items
     */
    private function sendBatch(array $authData, array $items): Response
    {
        return Http::withToken($authData['access_token'])
            ->connectTimeout(3)
            ->timeout(15)
            ->withHeaders([
                'X-BRING-API-KEY' => self::API_KEY,
                'X-BRING-CLIENT' => 'webApp',
            ])
            ->put(self::BASE_URL.'/bringlists/'.rawurlencode($authData['list_uuid']), [
                'changes' => $items,
            ]);
    }

    private function authCacheKey(BringAccount $account): string
    {
        return 'bring_auth_data_'.$account->getKey();
    }
}
