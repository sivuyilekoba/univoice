<?php

namespace App\Services\Conversations;

use App\Enums\ConversationPriority;
use App\Enums\ConversationStatus;
use App\Models\Account;
use App\Models\Contact;
use App\Models\ContactInbox;
use App\Models\Conversation;
use App\Models\Inbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ConversationBuilder
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(
        Inbox $inbox,
        Contact $contact,
        ?ContactInbox $contactInbox = null,
        array $attributes = [],
    ): Conversation {
        return DB::transaction(function () use ($inbox, $contact, $contactInbox, $attributes): Conversation {
            // Lock the account row to serialise display_id allocation per account.
            Account::query()->whereKey($inbox->account_id)->lockForUpdate()->first();

            $displayId = (int) Conversation::query()
                ->withoutGlobalScope('account')
                ->where('account_id', $inbox->account_id)
                ->max('display_id') + 1;

            return Conversation::query()->create([
                'account_id' => $inbox->account_id,
                'inbox_id' => $inbox->getKey(),
                'contact_id' => $contact->getKey(),
                'contact_inbox_id' => $contactInbox?->getKey(),
                'status' => ConversationStatus::Open,
                'priority' => ConversationPriority::Medium,
                'uuid' => (string) Str::uuid(),
                'display_id' => $displayId,
                'waiting_since' => now(),
                'last_activity_at' => now(),
                ...$attributes,
            ]);
        });
    }
}
