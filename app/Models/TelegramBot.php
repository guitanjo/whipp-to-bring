<?php

namespace App\Models;

use Database\Factories\TelegramBotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $user_id
 * @property string $telegram_bot_id
 * @property string|null $bot_username
 * @property string $token
 * @property string $webhook_secret
 * @property string|null $chat_id
 * @property string|null $link_code_hash
 * @property Carbon|null $link_expires_at
 */
#[Fillable([
    'user_id',
    'telegram_bot_id',
    'bot_username',
    'token',
    'webhook_secret',
    'chat_id',
    'link_code_hash',
    'link_expires_at',
])]
#[Hidden(['token', 'webhook_secret', 'link_code_hash'])]
class TelegramBot extends Model
{
    /** @use HasFactory<TelegramBotFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'webhook_secret' => 'encrypted',
            'link_expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
