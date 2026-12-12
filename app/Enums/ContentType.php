<?php

namespace App\Enums;

enum ContentType: string
{
    case Text = 'text';
    case InputCsat = 'input_csat';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
