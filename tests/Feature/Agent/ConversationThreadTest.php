<?php

use App\Models\Account;
use App\Models\CannedResponse;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Inbox;
use App\Models\Label;
use App\Models\Team;
use App\Models\User;
use App\Services\Messages\MessageBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->account = Account::factory()->create();
    $this->inbox = Inbox::factory()->create(['account_id' => $this->account->getKey()]);
    $this->agent = User::factory()->agentOf($this->account)->create();
    $this->inbox->members()->attach($this->agent->getKey());
    $this->contact = Contact::factory()->create([
        'account_id' => $this->account->getKey(),
        'name' => 'Ada Lovelace',
    ]);
    $this->conversation = Conversation::factory()
        ->forInbox($this->inbox)
        ->forContact($this->contact)
        ->create();
});

it('renders the open conversation and its messages', function (): void {
    $messages = app(MessageBuilder::class);

    $messages->incoming($this->conversation, $this->contact, 'Do you ship to Europe?');
    $messages->outgoing($this->conversation->fresh(), $this->agent, 'Yes, we do.');
    $messages->outgoing($this->conversation->fresh(), $this->agent, 'Checking stock', private: true);

    $this->actingAs($this->agent)
        ->get(route('inbox', ['conversation' => $this->conversation->getKey()]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agent/Inbox')
            ->where('activeId', $this->conversation->getKey())
            ->where('thread.id', $this->conversation->getKey())
            ->where('thread.contact.name', 'Ada Lovelace')
            ->where('thread.inbox.id', $this->inbox->getKey())
            ->has('thread.messages', 3)
            ->where('thread.messages.0.message_type', 'incoming')
            ->where('thread.messages.0.sender.type', 'contact')
            ->where('thread.messages.1.message_type', 'outgoing')
            ->where('thread.messages.1.sender.name', $this->agent->availableName())
            ->where('thread.messages.2.private', true));
});

it('returns no thread when no conversation is selected', function (): void {
    $this->actingAs($this->agent)
        ->get(route('inbox'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('activeId', null)
            ->where('thread', null));
});

it('passes the members, teams, labels and canned responses used by the actions', function (): void {
    Team::factory()->create(['account_id' => $this->account->getKey(), 'name' => 'Support']);
    Label::factory()->create(['account_id' => $this->account->getKey(), 'title' => 'billing']);
    CannedResponse::factory()->create([
        'account_id' => $this->account->getKey(),
        'short_code' => 'greet',
        'content' => 'Hi there!',
    ]);

    $this->actingAs($this->agent)
        ->get(route('inbox', ['conversation' => $this->conversation->getKey()]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('members.0.id', $this->agent->getKey())
            ->where('teams.0.name', 'Support')
            ->where('labels.0.title', 'billing')
            ->where('cannedResponses.0.short_code', 'greet'));
});

it('forbids agents outside the conversation inbox from opening it', function (): void {
    $outsider = User::factory()->agentOf($this->account)->create();

    $this->actingAs($outsider)
        ->get(route('inbox', ['conversation' => $this->conversation->getKey()]))
        ->assertForbidden();
});

it('does not leak conversations from another workspace', function (): void {
    $otherAccount = Account::factory()->create();
    $otherInbox = Inbox::factory()->create(['account_id' => $otherAccount->getKey()]);
    $otherContact = Contact::factory()->create(['account_id' => $otherAccount->getKey()]);
    $foreign = Conversation::factory()
        ->forInbox($otherInbox)
        ->forContact($otherContact)
        ->create();

    $this->actingAs($this->agent)
        ->get(route('inbox', ['conversation' => $foreign->getKey()]))
        ->assertNotFound();
});
