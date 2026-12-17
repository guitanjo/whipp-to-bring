<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use JsonException;
use RuntimeException;

class ShoppingListParserService
{
    private const PHOTO_EXTRACTION_PROMPT = 'Extrahiere alle Lebensmittel und Einkaufsartikel aus diesem Screenshot. Ignoriere UI-Elemente, Überschriften oder bereits abgehakte Elemente, falls erkennbar. Antworte ausschließlich mit einem JSON-Array im Format: [{"item": "Produktname", "spec": "Menge/Einheit oder leerer String"}].';

    /**
     * @return array<int, array{item: string, spec: string}>
     */
    public function parseFromText(string $text): array
    {
        $items = [];
        $listMarkerPattern = '/^\s*(?:[-*•]\s+|\[\s*[xX ]\s*\]\s*|\d+[.)]\s+)/u';
        $hasFormattedListHeading = preg_match('/^[ \t]*🛒?[ \t]*Einkaufsliste[ \t]*[·:–—-]/imu', $text) === 1;
        $hasListMarkers = preg_match($listMarkerPattern.'m', $text) === 1;
        $unitPattern = '(?:kg|g|mg|l|ml|cl|x|stk\.?|stücke?|packungen?|pack|dosen?|flaschen?|bund|paar)';
        $fractionPattern = '(?:\d+\s*)?[½¼¾⅓⅔⅛⅜⅝⅞]';
        $quantityPattern = '(?:\d+(?:[,.]\d+)?(?:\s*'.$unitPattern.')?|'.$fractionPattern.'(?:\s*'.$unitPattern.')?)';

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            if ($hasFormattedListHeading && $hasListMarkers && preg_match($listMarkerPattern, $line) !== 1) {
                continue;
            }

            $line = preg_replace('/^\s*(?:(?:[-*•]\s*)|(?:\[\s*[xX ]\s*\]\s*)|(?:\d+[.)]\s+))+/', '', $line) ?? $line;
            $line = trim($line);

            if ($line === '' || $this->isHeader($line)) {
                continue;
            }

            $spec = '';

            if (preg_match('/^(.+?)\s+[—–]\s+(.+)$/u', $line, $matches) === 1) {
                $line = trim($matches[1]);
                $spec = trim($matches[2]);
            } elseif (preg_match('/^(.+?)\s*\(\s*('.$quantityPattern.')\s*\)\s*$/iu', $line, $matches) === 1) {
                $line = trim($matches[1]);
                $spec = trim($matches[2]);
            } elseif (preg_match('/^('.$quantityPattern.')\s+(.+)$/iu', $line, $matches) === 1) {
                $spec = trim($matches[1]);
                $line = trim($matches[2]);
            } elseif (preg_match('/^(.+?)\s+('.$quantityPattern.')$/iu', $line, $matches) === 1) {
                $line = trim($matches[1]);
                $spec = trim($matches[2]);
            }

            if ($line !== '') {
                $items[] = [
                    'item' => $line,
                    'spec' => $spec,
                ];
            }
        }

        return $this->deduplicateItems($items);
    }

    /**
     * @return array<int, array{item: string, spec: string}>
     */
    public function parseFromTelegramPhoto(string $fileId, string $botToken): array
    {
        $apiKey = config('services.gemini.api_key');

        if ($botToken === '' || ! is_string($apiKey) || $apiKey === '') {
            throw new RuntimeException('Telegram bot and Gemini API credentials must be configured.');
        }

        if ($fileId === '') {
            throw new RuntimeException('Telegram photo is missing its file ID.');
        }

        $fileMetadata = Http::connectTimeout(3)
            ->timeout(10)
            ->get('https://api.telegram.org/bot'.$botToken.'/getFile', ['file_id' => $fileId])
            ->throw()
            ->json();
        $filePath = data_get($fileMetadata, 'result.file_path');

        if (data_get($fileMetadata, 'ok') !== true || ! is_string($filePath) || $filePath === '') {
            throw new RuntimeException('Telegram did not return a path for the requested photo.');
        }

        $imageResponse = Http::connectTimeout(3)
            ->timeout(20)
            ->get('https://api.telegram.org/file/bot'.$botToken.'/'.$filePath)
            ->throw();
        $mimeType = $this->imageMimeType($filePath, $imageResponse);

        $geminiResponse = Http::connectTimeout(3)
            ->timeout(30)
            ->post('https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key='.urlencode($apiKey), [
                'systemInstruction' => [
                    'parts' => [['text' => self::PHOTO_EXTRACTION_PROMPT]],
                ],
                'contents' => [[
                    'parts' => [[
                        'inlineData' => [
                            'mimeType' => $mimeType,
                            'data' => base64_encode($imageResponse->body()),
                        ],
                    ]],
                ]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                ],
            ])->throw();

        return $this->parseGeminiResponse($geminiResponse);
    }

    private function isHeader(string $line): bool
    {
        $normalized = rtrim(mb_strtolower(trim($line)), ': ');

        return in_array($normalized, ['einkaufsliste', 'shopping list', 'bring!', 'whipp'], true);
    }

    /**
     * @param  array<int, array{item: string, spec: string}>  $items
     * @return array<int, array{item: string, spec: string}>
     */
    private function deduplicateItems(array $items): array
    {
        $result = [];
        $indexes = [];
        $quantities = [];

        foreach ($items as $item) {
            $name = trim($item['item']);
            $spec = trim($item['spec']);

            if ($name === '') {
                continue;
            }

            $quantity = $this->parseQuantity($spec);
            $key = mb_strtolower($name).'|'.($quantity === null ? mb_strtolower($spec) : mb_strtolower($quantity['unit']));

            if (array_key_exists($key, $indexes)) {
                if ($quantity !== null) {
                    $index = $indexes[$key];
                    $quantities[$key] += $quantity['value'];
                    $result[$index] = [
                        'item' => $result[$index]['item'],
                        'spec' => $this->formatQuantity(
                            $quantities[$key],
                            $quantity['separator'],
                            $quantity['unit'],
                            $quantity['decimal_separator'],
                        ),
                    ];
                }

                continue;
            }

            $indexes[$key] = count($result);
            $result[] = ['item' => $name, 'spec' => $spec];

            if ($quantity !== null) {
                $quantities[$key] = $quantity['value'];
            }
        }

        return $result;
    }

    /**
     * @return array{value: float, separator: string, unit: string, decimal_separator: string}|null
     */
    private function parseQuantity(string $spec): ?array
    {
        if (preg_match('/^(\d+(?:[,.]\d+)?)(\s*)(.*)$/u', $spec, $matches) !== 1) {
            return null;
        }

        $decimalSeparator = str_contains($matches[1], ',') ? ',' : '.';

        return [
            'value' => (float) str_replace(',', '.', $matches[1]),
            'separator' => $matches[2],
            'unit' => trim($matches[3]),
            'decimal_separator' => $decimalSeparator,
        ];
    }

    private function formatQuantity(float $value, string $separator, string $unit, string $decimalSeparator): string
    {
        $formatted = rtrim(rtrim(number_format($value, 6, $decimalSeparator, ''), '0'), $decimalSeparator);

        return $formatted.($unit === '' ? '' : $separator.$unit);
    }

    private function imageMimeType(string $filePath, Response $response): string
    {
        $contentType = strtolower(trim(explode(';', $response->header('Content-Type'))[0]));

        if (in_array($contentType, ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/heic', 'image/heif'], true)) {
            return $contentType;
        }

        return match (strtolower(pathinfo($filePath, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'heic' => 'image/heic',
            'heif' => 'image/heif',
            default => throw new RuntimeException('Telegram photo has an unsupported image type.'),
        };
    }

    /**
     * @return array<int, array{item: string, spec: string}>
     */
    private function parseGeminiResponse(Response $response): array
    {
        $parts = data_get($response->json(), 'candidates.0.content.parts', []);
        $textParts = [];

        if (is_array($parts)) {
            foreach ($parts as $part) {
                if (is_array($part) && is_string($part['text'] ?? null)) {
                    $textParts[] = $part['text'];
                }
            }
        }

        $text = implode("\n", $textParts);

        try {
            $decoded = json_decode($text, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Gemini returned invalid JSON for the shopping list.', previous: $exception);
        }

        if (! is_array($decoded) || ! array_is_list($decoded)) {
            throw new RuntimeException('Gemini returned an invalid shopping list format.');
        }

        $items = [];

        foreach ($decoded as $item) {
            if (! is_array($item) || ! is_string($item['item'] ?? null)) {
                continue;
            }

            $name = trim($item['item']);

            if ($name === '') {
                continue;
            }

            $items[] = [
                'item' => $name,
                'spec' => is_string($item['spec'] ?? null) ? trim($item['spec']) : '',
            ];
        }

        return $this->deduplicateItems($items);
    }
}
