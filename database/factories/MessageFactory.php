<?php

namespace Database\Factories;

use App\Enums\ContentType;
use App\Enums\MessageType;
use App\Models\Account;
use App\Models\Conversation;
use App\Models\Inbox;
use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    protected $model = Message::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'inbox_id' => Inbox::factory(),
            'conversation_id' => Conversation::factory(),
            'sender_type' => null,
            'sender_id' => null,
            'message_type' => MessageType::Incoming,
            'content_type' => ContentType::Text,
            'private' => false,
            'content' => fake()->sentence(),
            'status' => null,
        ];
    }

    public function forConversation(Conversation $conversation): static
    {
        return $this->state(fn () => [
            'account_id' => $conversation->account_id,
            'inbox_id' => $conversation->inbox_id,
            'conversation_id' => $conversation->getKey(),
        ]);
    }
}
