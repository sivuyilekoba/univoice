<?php

namespace App\Enums;

enum MessageType: string
{
    case Incoming = 'incoming';
    case Outgoing = 'outgoing';
    case Activity = 'activity';
    case Template = 'template';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function isIncoming(): bool
    {
        return $this === self::Incoming;
    }

    public function isOutgoing(): bool
    {
        return $this === self::Outgoing;
    }

    public function isActivity(): bool
    {
        return $this === self::Activity;
    }
}
