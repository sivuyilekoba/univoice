<?php

namespace App\Models;

use App\Enums\ConversationPriority;
use App\Enums\ConversationStatus;
use App\Enums\MessageType;
use App\Models\Concerns\BelongsToAccount;
use App\Support\CurrentAccount;
use Database\Factories\ConversationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $account_id
 * @property int $inbox_id
 * @property int $contact_id
 * @property int|null $assignee_id
 * @property int|null $team_id
 * @property ConversationStatus $status
 * @property ConversationPriority $priority
 * @property int $display_id
 * @property string $uuid
 * @property Carbon|null $last_activity_at
 * @property Carbon|null $last_message_at
 * @property Carbon|null $first_reply_created_at
 * @property Carbon|null $waiting_since
 * @property-read Contact $contact
 * @property-read Inbox $inbox
 * @property-read User|null $assignee
 * @property-read Team|null $team
 * @property-read Message|null $lastMessage
 * @property-read Collection<int, Label> $labels
 */
#[Fillable([
    'account_id',
    'inbox_id',
    'contact_id',
    'contact_inbox_id',
    'assignee_id',
    'team_id',
    'status',
    'priority',
    'uuid',
    'display_id',
    'last_activity_at',
    'last_message_at',
    'first_reply_created_at',
    'waiting_since',
    'snoozed_until',
    'status_changed_at',
    'additional_attributes',
])]
class Conversation extends Model
{
    /** @use HasFactory<ConversationFactory> */
    use BelongsToAccount, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ConversationStatus::class,
            'priority' => ConversationPriority::class,
            'last_activity_at' => 'datetime',
            'last_message_at' => 'datetime',
            'first_reply_created_at' => 'datetime',
            'waiting_since' => 'datetime',
            'snoozed_until' => 'datetime',
            'status_changed_at' => 'datetime',
            'additional_attributes' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Conversation $conversation): void {
            $conversation->uuid ??= (string) Str::uuid();
            $conversation->status_changed_at ??= now();
        });
    }

    /**
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    /**
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * @return BelongsTo<ContactInbox, $this>
     */
    public function contactInbox(): BelongsTo
    {
        return $this->belongsTo(ContactInbox::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * @return HasOne<Message, $this>
     */
    public function lastMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /**
     * @return BelongsToMany<Label, $this>
     */
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class, 'conversation_labels')->withTimestamps();
    }

    /**
     * @return HasMany<ConversationRead, $this>
     */
    public function reads(): HasMany
    {
        return $this->hasMany(ConversationRead::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeWithStatus(Builder $query, ConversationStatus $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Restrict the query to conversations the user may see in the account:
     * administrators see everything, agents see their inboxes and teams.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleTo(Builder $query, User $user, ?Account $account = null): Builder
    {
        $account ??= CurrentAccount::get();

        if ($account !== null && $user->isAdministratorOf($account)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($user): void {
            $query->whereIn('conversations.inbox_id', function (QueryBuilder $query) use ($user): void {
                $query->select('inbox_id')->from('inbox_members')->where('user_id', $user->getKey());
            })->orWhereIn('conversations.team_id', function (QueryBuilder $query) use ($user): void {
                $query->select('team_id')->from('team_members')->where('user_id', $user->getKey());
            });
        });
    }

    /**
     * Select the number of incoming messages the user has not seen yet.
     *
     * Private notes and outgoing replies never count; a conversation without a
     * read record treats every incoming message as unread.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeWithUnreadCountFor(Builder $query, User $user): Builder
    {
        return $query->addSelect([
            'unread_count' => Message::query()
                ->selectRaw('count(*)')
                ->whereColumn('messages.conversation_id', 'conversations.id')
                ->where('messages.message_type', MessageType::Incoming->value)
                ->where('messages.private', false)
                ->whereRaw(
                    'messages.created_at > coalesce((select last_seen_at from conversation_reads where conversation_reads.conversation_id = conversations.id and conversation_reads.user_id = ?), ?)',
                    [$user->getKey(), '1970-01-01 00:00:00'],
                ),
        ]);
    }

    public function markReadBy(User $user): ConversationRead
    {
        return $this->reads()->updateOrCreate(
            ['user_id' => $user->getKey()],
            ['last_seen_at' => now()],
        );
    }

    public function lastSeenBy(User $user): mixed
    {
        return $this->reads()->where('user_id', $user->getKey())->value('last_seen_at');
    }

    public function unreadCountFor(User $user): int
    {
        $lastSeenAt = $this->lastSeenBy($user);

        return $this->messages()
            ->where('message_type', MessageType::Incoming)
            ->when($lastSeenAt, fn (Builder $query) => $query->where('created_at', '>', $lastSeenAt))
            ->count();
    }
}
