<?php

namespace App\Services\Conversations;

use App\Enums\ConversationStatus;
use App\Models\Conversation;
use App\Services\Messages\MessageBuilder;

class ConversationStatusService
{
    public function __construct(protected MessageBuilder $messages) {}

    public function update(Conversation $conversation, ConversationStatus $status): Conversation
    {
        if ($conversation->status === $status) {
            return $conversation;
        }

        $conversation->status = $status;
        $conversation->status_changed_at = now();
        $conversation->snoozed_until = $status === ConversationStatus::Snoozed
            ? now()->addHours(4)
            : null;

        if ($status->isClosed()) {
            $conversation->waiting_since = null;
        }

        $conversation->save();

        $this->messages->activity($conversation, "Conversation marked as {$status->label()}");

        return $conversation;
    }
}
