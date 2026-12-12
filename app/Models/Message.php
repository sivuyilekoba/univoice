<?php

namespace App\Models;

use App\Enums\ContentType;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Concerns\BelongsToAccount;
use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $conversation_id
 * @property MessageType $message_type
 * @property ContentType $content_type
 * @property MessageStatus|null $status
 * @property bool $private
 * @property string|null $content
 * @property-read Collection<int, Attachment> $attachments
 */
#[Fillable([
    'account_id',
    'inbox_id',
    'conversation_id',
    'sender_type',
    'sender_id',
    'message_type',
    'content_type',
    'private',
    'content',
    'content_attributes',
    'status',
    'source_id',
])]
class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use BelongsToAccount, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'message_type' => MessageType::class,
            'content_type' => ContentType::class,
            'status' => MessageStatus::class,
            'private' => 'boolean',
            'content_attributes' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function sender(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<Attachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeIncoming(Builder $query): Builder
    {
        return $query->where('message_type', MessageType::Incoming);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOutgoing(Builder $query): Builder
    {
        return $query->where('message_type', MessageType::Outgoing);
    }

    /**
     * Messages a visitor is allowed to see: public chat in both directions.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublic(Builder $query): Builder
    {
        return $query
            ->where('private', false)
            ->whereIn('message_type', [MessageType::Incoming, MessageType::Outgoing]);
    }

    public function isPrivate(): bool
    {
        return $this->private;
    }

    public function isFromContact(): bool
    {
        return $this->sender_type === (new Contact)->getMorphClass();
    }

    public function isFromUser(): bool
    {
        return $this->sender_type === (new User)->getMorphClass();
    }
}
