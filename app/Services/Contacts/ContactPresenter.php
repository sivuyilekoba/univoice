<?php

namespace App\Services\Contacts;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Note;
use App\Models\User;

class ContactPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function summary(Contact $contact): array
    {
        return [
            'id' => $contact->getKey(),
            'name' => $contact->name,
            'email' => $contact->email,
            'phone_number' => $contact->phone_number,
            'identifier' => $contact->identifier,
            'blocked' => $contact->isBlocked(),
            'last_activity_at' => $contact->last_activity_at?->toIso8601String(),
            'created_at' => $contact->created_at?->toIso8601String(),
        ];
    }

    /**
     * Contact details with internal notes and the conversations the user may see.
     *
     * @return array<string, mixed>
     */
    public function detail(Contact $contact, User $user, Account $account): array
    {
        $notes = $contact->notes()
            ->with('user')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Note $note): array => [
                'id' => $note->getKey(),
                'content' => $note->content,
                'created_at' => $note->created_at?->toIso8601String(),
                'author' => $note->user === null ? null : [
                    'id' => $note->user->getKey(),
                    'name' => $note->user->availableName(),
                ],
            ])
            ->all();

        $conversations = Conversation::query()
            ->visibleTo($user, $account)
            ->where('contact_id', $contact->getKey())
            ->with('inbox')
            ->orderByDesc('last_activity_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Conversation $conversation): array => [
                'id' => $conversation->getKey(),
                'display_id' => $conversation->display_id,
                'status' => $conversation->status->value,
                'waiting_since' => $conversation->waiting_since?->toIso8601String(),
                'last_activity_at' => $conversation->last_activity_at?->toIso8601String(),
                'inbox' => [
                    'id' => $conversation->inbox->getKey(),
                    'name' => $conversation->inbox->name,
                ],
            ])
            ->all();

        return [
            ...$this->summary($contact),
            'notes' => $notes,
            'conversations' => $conversations,
        ];
    }
}
