<?php

namespace App\Enums;

enum AttachmentFileType: string
{
    case Image = 'image';
    case Audio = 'audio';
    case Video = 'video';
    case File = 'file';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
