<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property int $account_id
 * @property string $name
 * @property string|null $email
 * @property string|null $phone_number
 * @property string|null $identifier
 * @property bool $blocked
 * @property Carbon|null $last_activity_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'account_id',
    'name',
    'email',
    'phone_number',
    'identifier',
    'avatar_path',
    'additional_attributes',
    'custom_attributes',
    'last_activity_at',
    'blocked',
])]
class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use BelongsToAccount, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'additional_attributes' => 'array',
            'custom_attributes' => 'array',
            'last_activity_at' => 'datetime',
            'blocked' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Conversation, $this>
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    /**
     * @return HasMany<ContactInbox, $this>
     */
    public function contactInboxes(): HasMany
    {
        return $this->hasMany(ContactInbox::class);
    }

    /**
     * @return BelongsToMany<Inbox, $this>
     */
    public function inboxes(): BelongsToMany
    {
        return $this->belongsToMany(Inbox::class, 'contact_inboxes')
            ->withPivot('source_id')
            ->withTimestamps();
    }

    /**
     * @return MorphMany<Message, $this>
     */
    public function messages(): MorphMany
    {
        return $this->morphMany(Message::class, 'sender');
    }

    /**
     * @return HasMany<Note, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function contactInboxFor(Inbox|int $inbox): ?ContactInbox
    {
        $inboxId = $inbox instanceof Inbox ? $inbox->getKey() : $inbox;

        return $this->contactInboxes()->where('inbox_id', $inboxId)->first();
    }

    public function isBlocked(): bool
    {
        return $this->blocked ?? false;
    }
}
