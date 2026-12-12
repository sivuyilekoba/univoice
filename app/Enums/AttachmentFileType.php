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

    /**
     * Classify an uploaded file by its MIME type.
     */
    public static function fromMimeType(?string $mimeType): self
    {
        return match (true) {
            $mimeType === null => self::File,
            str_starts_with($mimeType, 'image/') => self::Image,
            str_starts_with($mimeType, 'audio/') => self::Audio,
            str_starts_with($mimeType, 'video/') => self::Video,
            default => self::File,
        };
    }
}
