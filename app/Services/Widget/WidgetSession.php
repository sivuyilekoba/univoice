<?php

namespace App\Services\Widget;

use App\Models\Channel\WebWidget;
use App\Models\Contact;
use App\Models\ContactInbox;
use App\Models\Conversation;
use App\Models\Inbox;
use App\Services\Conversations\ConversationBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Resolves the visitor behind a public widget token.
 *
 * The inactive identity is the per-inbox source id stored on the visitor's
 * session: a source id is only ever read back for the inbox that issued it, so
 * two widgets can never see each other's conversations.
 */
class WidgetSession
{
    public function __construct(
        protected ConversationBuilder $conversations,
    ) {}

    /**
     * Resolve the inbox that owns the public website token.
     */
    public function inbox(string $token): Inbox
    {
        $channel = WebWidget::query()
            ->where('website_token', $token)
            ->first();

        abort_if($channel === null, 404);

        $inbox = $channel->inbox;

        abort_if($inbox === null, 404);

        return $inbox;
    }

    /**
     * The visitor session for this inbox, if the browser already has one.
     */
    public function current(Request $request, Inbox $inbox): ?ContactInbox
    {
        $sourceId = $request->session()->get($this->key($inbox));

        if (! is_string($sourceId) || $sourceId === '') {
            return null;
        }

        return ContactInbox::query()
            ->with(['contact', 'inbox'])
            ->where('inbox_id', $inbox->getKey())
            ->where('source_id', $sourceId)
            ->first();
    }

    /**
     * Resolve (or create) the visitor and bind their source id to the session.
     *
     * @param  array{name?: string|null, email?: string|null}  $data
     */
    public function start(Request $request, Inbox $inbox, array $data): ContactInbox
    {
        $contact = $this->resolveContact($inbox, $data);

        abort_if($contact->isBlocked(), 403, 'This contact is blocked.');

        $contactInbox = ContactInbox::query()
            ->where('inbox_id', $inbox->getKey())
            ->where('contact_id', $contact->getKey())
            ->first();

        if ($contactInbox === null) {
            $contactInbox = ContactInbox::query()->create([
                'contact_id' => $contact->getKey(),
                'inbox_id' => $inbox->getKey(),
                'source_id' => (string) Str::uuid(),
            ]);
        }

        $request->session()->put($this->key($inbox), $contactInbox->source_id);

        $contactInbox->setRelation('contact', $contact);
        $contactInbox->setRelation('inbox', $inbox);

        return $contactInbox;
    }

    /**
     * The most recent conversation for the visitor, created on demand.
     */
    public function conversation(ContactInbox $contactInbox): Conversation
    {
        $existing = Conversation::query()
            ->where('contact_inbox_id', $contactInbox->getKey())
            ->latest('id')
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $inbox = $contactInbox->inbox;
        $contact = $contactInbox->contact;

        abort_if($inbox === null || $contact === null, 404);

        return $this->conversations->create($inbox, $contact, $contactInbox);
    }

    /**
     * Reuse the account contact sharing this email, otherwise create one.
     *
     * @param  array{name?: string|null, email?: string|null}  $data
     */
    protected function resolveContact(Inbox $inbox, array $data): Contact
    {
        $email = $data['email'] ?? null;

        if ($email !== null) {
            $contact = Contact::query()
                ->where('account_id', $inbox->account_id)
                ->where('email', $email)
                ->first();

            if ($contact !== null) {
                return $contact;
            }
        }

        return Contact::query()->create([
            'account_id' => $inbox->account_id,
            'name' => $data['name'] ?? '',
            'email' => $email,
            'last_activity_at' => now(),
        ]);
    }

    protected function key(Inbox $inbox): string
    {
        return 'widget.'.$inbox->getKey().'.source_id';
    }
}
