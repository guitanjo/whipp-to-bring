<?php

namespace Database\Factories;

use App\Models\BringAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BringAccount>
 */
class BringAccountFactory extends Factory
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
            'email' => fake()->safeEmail(),
            'password' => fake()->password(),
            'list_uuid' => fake()->uuid(),
        ];
    }
}
