<?php

namespace App\Models;

use Database\Factories\TelegramBringImportLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $user_id
 * @property string $status
 * @property array<string, mixed> $telegram_message
 * @property array<int, array<string, mixed>>|null $parsed_items
 * @property array<string, mixed>|null $bring_request
 * @property array<int, array<string, mixed>>|null $bring_responses
 * @property string|null $error
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'status', 'telegram_message', 'parsed_items', 'bring_request', 'bring_responses', 'error'])]
class TelegramBringImportLog extends Model
{
    /** @use HasFactory<TelegramBringImportLogFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'telegram_message' => 'array',
            'parsed_items' => 'array',
            'bring_request' => 'array',
            'bring_responses' => 'array',
        ];
    }

    /**
     * @param  array<string, mixed>  $message
     * @return array<string, mixed>
     */
    public static function summarizeTelegramMessage(array $message): array
    {
        $summary = [];
        $messageId = $message['message_id'] ?? null;

        if (is_int($messageId) || is_string($messageId)) {
            $summary['message_id'] = $messageId;
        }

        foreach (['text', 'caption'] as $field) {
            if (is_string($message[$field] ?? null)) {
                $summary[$field] = $message[$field];
            }
        }

        $chat = $message['chat'] ?? [];

        foreach (['type', 'title'] as $field) {
            if (is_string(data_get($chat, $field))) {
                $summary['chat_'.$field] = data_get($chat, $field);
            }
        }

        $photos = $message['photo'] ?? [];

        if (is_array($photos) && $photos !== []) {
            $largestPhoto = end($photos);
            $summary['photo'] = [
                'count' => count($photos),
                'file_id_received' => is_string(data_get($largestPhoto, 'file_id')),
                'width' => data_get($largestPhoto, 'width'),
                'height' => data_get($largestPhoto, 'height'),
                'file_size' => data_get($largestPhoto, 'file_size'),
            ];
        }

        return $summary;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
