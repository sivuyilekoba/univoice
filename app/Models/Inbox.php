<?php

namespace App\Models;

use App\Models\Channel\WebWidget;
use App\Models\Concerns\BelongsToAccount;
use Database\Factories\InboxFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $account_id
 * @property string $name
 * @property string $channel_type
 * @property int $channel_id
 */
#[Fillable([
    'account_id',
    'name',
    'channel_type',
    'channel_id',
    'enable_auto_assignment',
    'greeting_enabled',
    'greeting_message',
    'timezone',
    'settings',
])]
class Inbox extends Model
{
    /** @use HasFactory<InboxFactory> */
    use BelongsToAccount, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enable_auto_assignment' => 'boolean',
            'greeting_enabled' => 'boolean',
            'settings' => 'array',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function channel(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<Conversation, $this>
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'inbox_members')->withTimestamps();
    }

    public function isWebWidget(): bool
    {
        return $this->channel_type === WebWidget::class;
    }

    public function webWidget(): ?WebWidget
    {
        $channel = $this->channel;

        return $channel instanceof WebWidget ? $channel : null;
    }
}
