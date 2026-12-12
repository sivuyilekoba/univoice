<?php

namespace App\Services\Widget;

use App\Models\Attachment;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Support\Facades\Storage;

/**
 * Shapes conversation messages for the public widget.
 *
 * Only messages a visitor is allowed to see are returned, and nothing internal
 * (private flag, agent identity, assignment) leaks into the payload.
 */
class WidgetMessagePresenter
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function collection(Conversation $conversation): array
    {
        return $conversation->messages()
            ->public()
            ->with(['attachments'])
            ->orderBy('id')
            ->get()
            ->map(fn (Message $message): array => $this->one($message))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function one(Message $message): array
    {
        return [
            'id' => $message->getKey(),
            'content' => $message->content,
            'type' => $message->message_type->value,
            'created_at' => $message->created_at?->toIso8601String(),
            'attachments' => $message->attachments
                ->map(fn (Attachment $attachment): array => [
                    'id' => $attachment->getKey(),
                    'file_type' => $attachment->file_type->value,
                    'url' => $attachment->file_path === null
                        ? $attachment->external_url
                        : Storage::disk('public')->url($attachment->file_path),
                    'name' => data_get($attachment->meta, 'name'),
                    'size' => data_get($attachment->meta, 'size'),
                ])
                ->all(),
        ];
    }
}
