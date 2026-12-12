<?php

namespace App\Models;

use App\Enums\AttachmentFileType;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $account_id
 * @property int $message_id
 * @property string|null $file_path
 * @property string|null $external_url
 * @property AttachmentFileType $file_type
 * @property array<string, mixed>|null $meta
 */
#[Fillable([
    'account_id',
    'message_id',
    'file_path',
    'external_url',
    'file_type',
    'meta',
])]
class Attachment extends Model
{
    use BelongsToAccount;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_type' => AttachmentFileType::class,
            'meta' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }
}
