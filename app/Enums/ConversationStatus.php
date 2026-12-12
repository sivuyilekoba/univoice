<?php

namespace App\Enums;

enum ConversationStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
    case Pending = 'pending';
    case Snoozed = 'snoozed';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function isClosed(): bool
    {
        return $this === self::Resolved;
    }

    public function reopensOnIncoming(): bool
    {
        return $this === self::Resolved || $this === self::Snoozed;
    }
}
