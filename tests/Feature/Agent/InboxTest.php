<?php

use App\Enums\ConversationStatus;
use App\Models\Account;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Inbox;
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
    $this->contact = Contact::factory()->create(['account_id' => $this->account->getKey()]);
});

function deskConversation(Inbox $inbox, Contact $contact, array $attributes = []): Conversation
{
    return Conversation::factory()
        ->forInbox($inbox)
        ->forContact($contact)
        ->create($attributes);
}

it('renders the desk with the conversations an agent may see', function (): void {
    $conversation = deskConversation($this->inbox, $this->contact);

    $this->actingAs($this->agent)
        ->get(route('inbox'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agent/Inbox')
            ->where('workspace.name', $this->account->name)
            ->where('filters.scope', 'all')
            ->where('filters.status', 'open')
            ->where('filters.sort', 'latest')
            ->has('conversations.data', 1)
            ->where('conversations.data.0.id', $conversation->getKey())
            ->where('conversations.data.0.contact.id', $this->contact->getKey())
            ->where('conversations.data.0.inbox.id', $this->inbox->getKey())
            ->where('counts.all', 1));
});

it('hides conversations from agents outside the inbox', function (): void {
    deskConversation($this->inbox, $this->contact);

    $outsider = User::factory()->agentOf($this->account)->create();

    $this->actingAs($outsider)
        ->get(route('inbox'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('conversations.data', 0)
            ->where('counts.all', 0));
});

it('shows every account conversation to administrators', function (): void {
    $conversation = deskConversation($this->inbox, $this->contact);

    $administrator = User::factory()->administratorOf($this->account)->create();

    $this->actingAs($administrator)
        ->get(route('inbox'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('conversations.data', 1)
            ->where('conversations.data.0.id', $conversation->getKey()));
});

it('rejects users who do not belong to a workspace', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('inbox'))
        ->assertForbidden();
});

it('filters the list by assignment scope', function (): void {
    $mine = deskConversation($this->inbox, $this->contact, ['assignee_id' => $this->agent->getKey()]);
    $unassigned = deskConversation($this->inbox, $this->contact);

    $this->actingAs($this->agent)
        ->get(route('inbox', ['scope' => 'me']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('conversations.data', 1)
            ->where('conversations.data.0.id', $mine->getKey())
            ->where('counts.me', 1)
            ->where('counts.unassigned', 1));

    $this->actingAs($this->agent)
        ->get(route('inbox', ['scope' => 'unassigned']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('conversations.data', 1)
            ->where('conversations.data.0.id', $unassigned->getKey()));

    $this->actingAs($this->agent)
        ->get(route('inbox'))
        ->assertInertia(fn (Assert $page) => $page->has('conversations.data', 2)->where('counts.all', 2));
});

it('filters the list by status and keeps per-status counts', function (): void {
    $open = deskConversation($this->inbox, $this->contact);
    $resolved = deskConversation($this->inbox, $this->contact, [
        'status' => ConversationStatus::Resolved,
        'waiting_since' => null,
    ]);

    $this->actingAs($this->agent)
        ->get(route('inbox'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('conversations.data', 1)
            ->where('conversations.data.0.id', $open->getKey())
            ->where('counts.statuses.open', 1)
            ->where('counts.statuses.resolved', 1));

    $this->actingAs($this->agent)
        ->get(route('inbox', ['status' => 'resolved']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('conversations.data', 1)
            ->where('conversations.data.0.id', $resolved->getKey()));

    $this->actingAs($this->agent)
        ->get(route('inbox', ['status' => 'all']))
        ->assertInertia(fn (Assert $page) => $page->has('conversations.data', 2));
});

it('paginates the conversation list', function (): void {
    Conversation::factory()
        ->forInbox($this->inbox)
        ->forContact($this->contact)
        ->count(30)
        ->create();

    $this->actingAs($this->agent)
        ->get(route('inbox'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('conversations.data', 25)
            ->where('conversations.total', 30)
            ->where('conversations.last_page', 2));

    $this->actingAs($this->agent)
        ->get(route('inbox', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page->has('conversations.data', 5));
});

it('reports unread incoming messages and clears them once seen', function (): void {
    $conversation = deskConversation($this->inbox, $this->contact);
    $messages = app(MessageBuilder::class);

    $messages->incoming($conversation, $this->contact, 'Hi, are you there?');

    $this->actingAs($this->agent)
        ->get(route('inbox'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('conversations.data.0.unread_count', 1)
            ->where('conversations.data.0.last_message.content', 'Hi, are you there?'));

    $conversation->markReadBy($this->agent);

    $this->actingAs($this->agent)
        ->get(route('inbox'))
        ->assertInertia(fn (Assert $page) => $page->where('conversations.data.0.unread_count', 0));

    $this->travel(2)->seconds();

    $messages->incoming($conversation->fresh(), $this->contact, 'Following up');

    $this->actingAs($this->agent)
        ->get(route('inbox'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('conversations.data.0.unread_count', 1)
            ->where('conversations.data.0.last_message.content', 'Following up'));
});

it('sorts the list by activity', function (): void {
    $older = deskConversation($this->inbox, $this->contact, [
        'last_activity_at' => now()->subHour(),
    ]);
    $newer = deskConversation($this->inbox, $this->contact);

    $this->actingAs($this->agent)
        ->get(route('inbox'))
        ->assertInertia(fn (Assert $page) => $page->where('conversations.data.0.id', $newer->getKey()));

    $this->actingAs($this->agent)
        ->get(route('inbox', ['sort' => 'oldest']))
        ->assertInertia(fn (Assert $page) => $page->where('conversations.data.0.id', $older->getKey()));
});
