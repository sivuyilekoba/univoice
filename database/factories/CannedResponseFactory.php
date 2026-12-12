<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\CannedResponse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CannedResponse>
 */
class CannedResponseFactory extends Factory
{
    protected $model = CannedResponse::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'short_code' => fake()->unique()->slug(2),
            'content' => fake()->paragraph(),
        ];
    }
}
