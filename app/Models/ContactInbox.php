<?php

namespace App\Models;

use Database\Factories\ContactInboxFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The per-channel identity of a contact (widget visitor uuid, email address,
 * phone number, provider id...). This is what public traffic resolves against.
 *
 * @property int $contact_id
 * @property int $inbox_id
 * @property string $source_id
 */
#[Fillable(['contact_id', 'inbox_id', 'source_id', 'hmac_verified'])]
class ContactInbox extends Model
{
    /** @use HasFactory<ContactInboxFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hmac_verified' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    /**
     * @return HasMany<Conversation, $this>
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }
}
