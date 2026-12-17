<?php

namespace Database\Factories;

use App\Models\TelegramBringImportLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TelegramBringImportLog>
 */
class TelegramBringImportLogFactory extends Factory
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
            'status' => 'succeeded',
            'telegram_message' => ['text' => 'Milch'],
            'parsed_items' => [['item' => 'Milch', 'spec' => '']],
            'bring_request' => null,
            'bring_responses' => null,
            'error' => null,
        ];
    }
}
