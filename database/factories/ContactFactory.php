<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    protected $model = Contact::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone_number' => null,
            'identifier' => null,
            'additional_attributes' => [],
            'custom_attributes' => [],
            'last_activity_at' => now(),
            'blocked' => false,
        ];
    }

    public function blocked(): static
    {
        return $this->state(fn () => ['blocked' => true]);
    }
}
