<?php

namespace App\Services\Messages;

use App\Enums\AttachmentFileType;
use App\Models\Message;
use Illuminate\Http\UploadedFile;

class AttachmentStore
{
    /**
     * Persist uploaded files for a message on the public disk.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function store(Message $message, array $files): void
    {
        foreach ($files as $file) {
            $path = $file->store(
                sprintf('attachments/%d/%d', $message->account_id, $message->getKey()),
                'public',
            );

            $message->attachments()->create([
                'account_id' => $message->account_id,
                'file_path' => $path,
                'file_type' => AttachmentFileType::fromMimeType($file->getMimeType()),
                'meta' => [
                    'name' => $file->getClientOriginalName(),
                    'size' => $file->getSize(),
                    'mime' => $file->getMimeType(),
                ],
            ]);
        }
    }
}
