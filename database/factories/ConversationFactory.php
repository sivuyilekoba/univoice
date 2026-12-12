<?php

namespace Database\Factories;

use App\Enums\ConversationPriority;
use App\Enums\ConversationStatus;
use App\Models\Account;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Inbox;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    protected $model = Conversation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'inbox_id' => Inbox::factory(),
            'contact_id' => Contact::factory(),
            'contact_inbox_id' => null,
            'status' => ConversationStatus::Open,
            'priority' => ConversationPriority::Medium,
            'uuid' => (string) Str::uuid(),
            'display_id' => fake()->unique()->numberBetween(1, 1_000_000),
            'last_activity_at' => now(),
            'waiting_since' => now(),
            'status_changed_at' => now(),
        ];
    }

    public function forInbox(Inbox $inbox): static
    {
        return $this->state(fn () => [
            'account_id' => $inbox->account_id,
            'inbox_id' => $inbox->getKey(),
        ]);
    }

    public function forContact(Contact $contact): static
    {
        return $this->state(fn () => [
            'contact_id' => $contact->getKey(),
        ]);
    }

    public function resolved(): static
    {
        return $this->state(fn () => [
            'status' => ConversationStatus::Resolved,
            'waiting_since' => null,
        ]);
    }
}
