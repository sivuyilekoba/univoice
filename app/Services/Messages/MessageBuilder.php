<?php

namespace App\Services\Messages;

use App\Enums\ContentType;
use App\Enums\ConversationStatus;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class MessageBuilder
{
    /**
     * Record a message from the customer and apply the conversation side effects:
     * bump activity, reopen closed conversations, mark it as waiting.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function incoming(
        Conversation $conversation,
        Contact $contact,
        string $content,
        array $attributes = [],
    ): Message {
        return DB::transaction(function () use ($conversation, $contact, $content, $attributes): Message {
            $message = $this->record($conversation, $contact, MessageType::Incoming, $content, $attributes);

            $conversation->forceFill([
                'last_activity_at' => now(),
                'last_message_at' => now(),
                'waiting_since' => $conversation->waiting_since ?? now(),
            ]);

            if ($conversation->status->reopensOnIncoming()) {
                $conversation->status = ConversationStatus::Open;
                $conversation->status_changed_at = now();
                $conversation->snoozed_until = null;
            }

            $conversation->save();

            $contact->forceFill(['last_activity_at' => now()])->save();

            return $message;
        });
    }

    /**
     * Record an agent reply or private note.
     *
     * Only public replies count as the first reply and clear the waiting time;
     * private notes are internal and leave the conversation metrics alone.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function outgoing(
        Conversation $conversation,
        User $user,
        string $content,
        bool $private = false,
        array $attributes = [],
    ): Message {
        return DB::transaction(function () use ($conversation, $user, $content, $private, $attributes): Message {
            $message = $this->record($conversation, $user, MessageType::Outgoing, $content, [
                'private' => $private,
                ...$attributes,
            ]);

            if ($private) {
                return $message;
            }

            $conversation->forceFill([
                'last_activity_at' => now(),
                'last_message_at' => now(),
                'first_reply_created_at' => $conversation->first_reply_created_at ?? now(),
                'waiting_since' => null,
            ])->save();

            return $message;
        });
    }

    /**
     * Record a system/activity message (assignment, status change, labels).
     */
    public function activity(Conversation $conversation, string $content): Message
    {
        return $this->record($conversation, null, MessageType::Activity, $content);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function record(
        Conversation $conversation,
        ?Model $sender,
        MessageType $type,
        string $content,
        array $attributes = [],
    ): Message {
        return $conversation->messages()->create([
            'account_id' => $conversation->account_id,
            'inbox_id' => $conversation->inbox_id,
            'sender_type' => $sender?->getMorphClass(),
            'sender_id' => $sender?->getKey(),
            'message_type' => $type,
            'content_type' => ContentType::Text,
            'private' => false,
            'content' => $content,
            'status' => $type->isOutgoing() ? MessageStatus::Sent : null,
            ...$attributes,
        ]);
    }
}
