<?php

namespace App\Services\Messages;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;

/**
 * Entry point for messages arriving from a public channel.
 *
 * The widget endpoint uses this today; email and Meta webhook controllers will
 * reuse it later, so ingest rules stay in one place.
 */
class InboundMessageIngestor
{
    public function __construct(protected MessageBuilder $messages) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function ingest(
        Conversation $conversation,
        Contact $contact,
        string $content,
        array $attributes = [],
    ): Message {
        return $this->messages->incoming($conversation, $contact, $content, $attributes);
    }
}
