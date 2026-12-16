<?php

namespace Database\Factories;

use App\Models\TelegramBot;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TelegramBot>
 */
class TelegramBotFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'telegram_bot_id' => (string) fake()->unique()->numberBetween(100000, 999999999),
            'bot_username' => fake()->userName().'_bot',
            'token' => '123456:'.Str::random(35),
            'webhook_secret' => Str::random(40),
            'chat_id' => null,
            'link_code_hash' => null,
            'link_expires_at' => null,
        ];
    }
}
