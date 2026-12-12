<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Channel\WebWidget;
use App\Models\Inbox;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inbox>
 */
class InboxFactory extends Factory
{
    protected $model = Inbox::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'name' => ucfirst(implode(' ', (array) fake()->words(2))),
            'channel_type' => WebWidget::class,
            'channel_id' => WebWidget::factory(),
            'enable_auto_assignment' => true,
            'greeting_enabled' => false,
            'greeting_message' => null,
            'timezone' => 'UTC',
            'settings' => [],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function webWidget(array $attributes = []): static
    {
        return $this->state(fn () => [
            'channel_type' => WebWidget::class,
            'channel_id' => WebWidget::factory()->state($attributes),
        ]);
    }
}
