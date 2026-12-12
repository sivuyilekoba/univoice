<?php

namespace App\Contracts;

use App\Models\Message;

/**
 * Contract implemented by every inbox channel.
 *
 * The MVP ships a single implementation (the website widget), but every
 * channel-specific concern lives behind this seam so that email, WhatsApp and
 * Facebook can be added without changing conversations, messages or the desk.
 */
interface Channel
{
    public function type(): string;

    public function displayName(): string;

    /**
     * Deliver an outgoing message through the channel.
     *
     * In-app channels (the widget) have nothing to dispatch: the agent's reply
     * is already visible to the visitor via polling.
     */
    public function send(Message $message): void;
}
