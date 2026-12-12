<?php

use App\Enums\ConversationStatus;
use App\Enums\MessageType;
use App\Models\Account;
use App\Models\Contact;
use App\Models\ContactInbox;
use App\Models\Conversation;
use App\Models\Inbox;
use App\Models\Message;
use App\Models\User;
use App\Services\Conversations\ConversationStatusService;
use App\Services\Messages\MessageBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $attributes
 */
function widgetInbox(Account $account, array $attributes = []): Inbox
{
    return Inbox::factory()
        ->for($account)
        ->webWidget([
            'welcome_title' => 'Welcome to Univoice',
            'pre_chat_form_enabled' => true,
            'pre_chat_form_options' => ['require_email' => true],
            ...$attributes,
        ])
        ->create(['name' => 'Website']);
}

function widgetToken(Inbox $inbox): string
{
    return (string) $inbox->webWidget()->website_token;
}

beforeEach(function (): void {
    $this->account = Account::factory()->create();
    $this->inbox = widgetInbox($this->account);
    $this->token = widgetToken($this->inbox);
});

it('renders the public chat for a valid token', function (): void {
    $this->get(route('widget.chat', ['token' => $this->token]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('widget/Chat')
            ->where('token', $this->token)
            ->where('visitor', null)
            ->where('embedded', false)
            ->where('channel.title', 'Welcome to Univoice')
            ->where('channel.pre_chat_form_enabled', true)
            ->where('channel.require_email', true)
            ->has('messages', 0));
});

it('renders the embed variant', function (): void {
    $this->get(route('widget.embed', ['token' => $this->token]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('widget/Chat')
            ->where('embedded', true));
});

it('returns 404 for an unknown token', function (): void {
    $this->get(route('widget.chat', ['token' => 'not-a-real-token']))
        ->assertNotFound();

    $this->post(route('widget.session', ['token' => 'not-a-real-token']), [])
        ->assertNotFound();
});

it('starts a conversation from the pre-chat form', function (): void {
    $this->post(route('widget.session', ['token' => $this->token]), [
        'name' => 'Jane Doe',
        'email' => 'Jane@Example.com',
        'message' => 'I need help with billing.',
    ])->assertRedirect(route('widget.chat', ['token' => $this->token]));

    $contact = Contact::query()->where('email', 'jane@example.com')->first();

    expect($contact)->not->toBeNull()
        ->and($contact->name)->toBe('Jane Doe')
        ->and($contact->account_id)->toBe($this->account->getKey());

    $contactInbox = ContactInbox::query()
        ->where('inbox_id', $this->inbox->getKey())
        ->where('contact_id', $contact->getKey())
        ->first();

    expect($contactInbox)->not->toBeNull()
        ->and($contactInbox->source_id)->not->toBe('');

    $conversation = Conversation::query()
        ->where('contact_inbox_id', $contactInbox->getKey())
        ->first();

    expect($conversation)->not->toBeNull()
        ->and($conversation->messages()->count())->toBe(1)
        ->and($conversation->messages()->first()->message_type)->toBe(MessageType::Incoming);
});

it('requires an email when the channel asks for one', function (): void {
    $this->post(route('widget.session', ['token' => $this->token]), [
        'name' => 'Jane Doe',
    ])->assertSessionHasErrors('email');

    expect(Contact::query()->count())->toBe(0);
});

it('resumes the same visitor and messages on the next page load', function (): void {
    $this->post(route('widget.session', ['token' => $this->token]), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'message' => 'First question',
    ])->assertRedirect();

    $this->get(route('widget.chat', ['token' => $this->token]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('visitor.name', 'Jane Doe')
            ->where('visitor.email', 'jane@example.com')
            ->has('messages', 1)
            ->where('messages.0.content', 'First question'));
});

it('reuses the contact and session when the same email starts again', function (): void {
    $this->post(route('widget.session', ['token' => $this->token]), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
    ])->assertRedirect();

    $this->flushSession();

    $this->post(route('widget.session', ['token' => $this->token]), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
    ])->assertRedirect();

    expect(Contact::query()->count())->toBe(1)
        ->and(ContactInbox::query()->count())->toBe(1)
        ->and(Conversation::query()->count())->toBe(1);
});

it('accepts visitor messages and polls them back', function (): void {
    $this->post(route('widget.session', ['token' => $this->token]), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
    ])->assertRedirect();

    $this->postJson(route('widget.messages.store', ['token' => $this->token]), [
        'content' => 'Are you there?',
    ])
        ->assertCreated()
        ->assertJsonPath('message.content', 'Are you there?')
        ->assertJsonPath('message.type', 'incoming');

    $this->getJson(route('widget.messages.index', ['token' => $this->token]))
        ->assertOk()
        ->assertJsonCount(1, 'messages')
        ->assertJsonPath('messages.0.content', 'Are you there?');
});

it('reopens a resolved conversation when the visitor writes again', function (): void {
    $this->post(route('widget.session', ['token' => $this->token]), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
    ])->assertRedirect();

    $conversation = Conversation::query()->firstOrFail();

    app(ConversationStatusService::class)->update($conversation, ConversationStatus::Resolved);

    expect($conversation->fresh()->status)->toBe(ConversationStatus::Resolved);

    $this->postJson(route('widget.messages.store', ['token' => $this->token]), [
        'content' => 'I still need help',
    ])->assertCreated();

    expect($conversation->fresh()->status)->toBe(ConversationStatus::Open)
        ->and($conversation->fresh()->waiting_since)->not->toBeNull();
});

it('hides private notes and activity from the visitor', function (): void {
    $this->post(route('widget.session', ['token' => $this->token]), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'message' => 'Visible question',
    ])->assertRedirect();

    $conversation = Conversation::query()->firstOrFail();
    $agent = User::factory()->agentOf($this->account)->create();
    $messages = app(MessageBuilder::class);

    $messages->outgoing($conversation, $agent, 'Visible reply');
    $messages->outgoing($conversation, $agent, 'Internal secret', private: true);
    $messages->activity($conversation, 'Conversation assigned to '.$agent->name);

    $response = $this->getJson(route('widget.messages.index', ['token' => $this->token]));

    $contents = collect($response->json('messages'))->pluck('content');

    expect($contents)->toContain('Visible question')
        ->and($contents)->toContain('Visible reply')
        ->and($contents)->not->toContain('Internal secret')
        ->and($contents)->not->toContain('Conversation assigned to '.$agent->name);
});

it('does not resume a session across different widget tokens', function (): void {
    $otherInbox = widgetInbox($this->account, [
        'website_token' => 'other-widget-token',
    ]);

    $this->post(route('widget.session', ['token' => $this->token]), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'message' => 'Only for the first widget',
    ])->assertRedirect();

    $this->get(route('widget.chat', ['token' => widgetToken($otherInbox)]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('visitor', null)
            ->has('messages', 0));

    $this->getJson(route('widget.messages.index', ['token' => widgetToken($otherInbox)]))
        ->assertOk()
        ->assertJsonCount(0, 'messages');
});

it('rejects visitor messages before a session starts', function (): void {
    $this->postJson(route('widget.messages.store', ['token' => $this->token]), [
        'content' => 'Hi',
    ])->assertForbidden();

    expect(Message::query()->count())->toBe(0);
});

it('validates the visitor message content', function (): void {
    $this->post(route('widget.session', ['token' => $this->token]), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
    ])->assertRedirect();

    $this->postJson(route('widget.messages.store', ['token' => $this->token]), [
        'content' => '',
    ])->assertUnprocessable()->assertJsonValidationErrors('content');
});

it('starts an anonymous session when the pre-chat form is disabled', function (): void {
    $inbox = widgetInbox($this->account, [
        'website_token' => 'anonymous-widget-token',
        'pre_chat_form_enabled' => false,
        'pre_chat_form_options' => [],
    ]);

    $token = widgetToken($inbox);

    $this->post(route('widget.session', ['token' => $token]), [
        'message' => 'Hello there',
    ])->assertRedirect(route('widget.chat', ['token' => $token]));

    $this->get(route('widget.chat', ['token' => $token]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('visitor.name', '')
            ->has('messages', 1)
            ->where('messages.0.content', 'Hello there'));
});
