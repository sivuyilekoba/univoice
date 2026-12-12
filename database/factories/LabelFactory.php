<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Label;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Label>
 */
class LabelFactory extends Factory
{
    protected $model = Label::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'title' => fake()->unique()->word(),
            'color' => '#1f93ff',
            'description' => null,
        ];
    }
}
