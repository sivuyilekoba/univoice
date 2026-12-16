<?php

namespace App\Services\Contacts;

use App\Enums\ConversationStatus;
use App\Models\Contact;
use App\Models\Conversation;
use App\Services\Conversations\ConversationStatusService;
use Illuminate\Support\Facades\DB;

class ContactService
{
    public function __construct(
        private readonly ConversationStatusService $statuses,
    ) {}

    /**
     * Block or unblock a contact. Blocking resolves every open conversation
     * and records the status change as an activity message.
     */
    public function setBlocked(Contact $contact, bool $blocked): Contact
    {
        return DB::transaction(function () use ($contact, $blocked): Contact {
            $contact->forceFill(['blocked' => $blocked])->save();

            if ($blocked) {
                $contact->conversations()
                    ->where('status', '!=', ConversationStatus::Resolved->value)
                    ->get()
                    ->each(function (Conversation $conversation): void {
                        $this->statuses->update($conversation, ConversationStatus::Resolved);
                    });
            }

            return $contact->refresh();
        });
    }
}
