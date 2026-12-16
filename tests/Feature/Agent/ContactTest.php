<?php

use App\Models\Account;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Inbox;
use App\Models\Note;
use App\Models\User;
use App\Services\Conversations\ConversationBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->account = Account::factory()->create(['name' => 'Univoice']);
    $this->inbox = Inbox::factory()->create([
        'account_id' => $this->account->getKey(),
        'name' => 'Website',
    ]);
    $this->agent = User::factory()->agentOf($this->account)->create();
    $this->inbox->members()->attach($this->agent->getKey());
    $this->contact = Contact::factory()->create([
        'account_id' => $this->account->getKey(),
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);
});

it('lists and searches only the current workspace contacts', function (): void {
    $otherAccount = Account::factory()->create();
    Contact::factory()->create([
        'account_id' => $this->account->getKey(),
        'name' => 'Grace Hopper',
        'email' => 'grace@example.com',
    ]);
    Contact::factory()->create([
        'account_id' => $otherAccount->getKey(),
        'name' => 'Ada Foreign',
        'email' => 'foreign@example.com',
    ]);

    $this->actingAs($this->agent)
        ->get(route('contacts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agent/Contacts')
            ->where('counts.total', 2)
            ->has('contacts.data', 2)
            ->where('selectedContact', null));

    $this->actingAs($this->agent)
        ->get(route('contacts.index', ['q' => 'ada']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.q', 'ada')
            ->has('contacts.data', 1)
            ->where('contacts.data.0.name', 'Ada Lovelace'));
});

it('shows a contact with notes and visible previous conversations', function (): void {
    $conversation = app(ConversationBuilder::class)
        ->create($this->inbox, $this->contact);
    Note::query()->create([
        'account_id' => $this->account->getKey(),
        'contact_id' => $this->contact->getKey(),
        'user_id' => $this->agent->getKey(),
        'content' => 'Prefers email follow-ups.',
    ]);

    $this->actingAs($this->agent)
        ->get(route('contacts.show', $this->contact))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agent/Contacts')
            ->where('selectedContact.id', $this->contact->getKey())
            ->where('selectedContact.name', 'Ada Lovelace')
            ->where('selectedContact.notes.0.content', 'Prefers email follow-ups.')
            ->where('selectedContact.notes.0.author.id', $this->agent->getKey())
            ->has('selectedContact.conversations', 1)
            ->where('selectedContact.conversations.0.id', $conversation->getKey()));
});

it('includes the active contact panel data on the desk', function (): void {
    $conversation = app(ConversationBuilder::class)
        ->create($this->inbox, $this->contact);

    $this->actingAs($this->agent)
        ->get(route('inbox', ['conversation' => $conversation->getKey()]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agent/Inbox')
            ->where('activeContact.id', $this->contact->getKey())
            ->where('activeContact.email', 'ada@example.com')
            ->has('activeContact.conversations', 1)
            ->has('activeContact.notes', 0));
});

it('creates a contact in the current workspace', function (): void {
    $this->actingAs($this->agent)
        ->post(route('contacts.store'), [
            'name' => '  Alan Turing  ',
            'email' => '  Alan@Example.com ',
            'phone_number' => '+14155550123',
            'identifier' => 'SS-42',
        ])
        ->assertRedirect();

    $created = Contact::query()->where('email', 'alan@example.com')->firstOrFail();

    expect($created->account_id)->toBe($this->account->getKey())
        ->and($created->name)->toBe('Alan Turing')
        ->and($created->phone_number)->toBe('+14155550123')
        ->and($created->identifier)->toBe('SS-42')
        ->and($created->blocked)->toBeFalse();
});

it('validates contact uniqueness inside the workspace only', function (): void {
    $this->actingAs($this->agent)
        ->post(route('contacts.store'), [
            'name' => 'Duplicate',
            'email' => 'ada@example.com',
        ])
        ->assertSessionHasErrors('email');

    $otherAccount = Account::factory()->create();
    $otherAgent = User::factory()->agentOf($otherAccount)->create();

    $this->actingAs($otherAgent)
        ->post(route('contacts.store'), [
            'name' => 'Other workspace Ada',
            'email' => 'ada@example.com',
        ])
        ->assertRedirect();

    expect(Contact::query()->where('email', 'ada@example.com')->count())->toBe(2);

    $this->actingAs($this->agent)
        ->post(route('contacts.store'), [
            'name' => 'Bad phone',
            'phone_number' => '0755 123456',
        ])
        ->assertSessionHasErrors('phone_number');
});

it('updates a contact profile', function (): void {
    $this->actingAs($this->agent)
        ->patch(route('contacts.update', $this->contact), [
            'name' => 'Ada King',
            'email' => 'ada.king@example.com',
            'identifier' => 'VIP-1',
        ])
        ->assertRedirect();

    $this->contact->refresh();

    expect($this->contact->name)->toBe('Ada King')
        ->and($this->contact->email)->toBe('ada.king@example.com')
        ->and($this->contact->identifier)->toBe('VIP-1');

    $other = Contact::factory()->create([
        'account_id' => $this->account->getKey(),
        'email' => 'taken@example.com',
    ]);

    $this->actingAs($this->agent)
        ->patch(route('contacts.update', $this->contact), [
            'email' => $other->email,
        ])
        ->assertSessionHasErrors('email');
});

it('deletes a contact', function (): void {
    $this->actingAs($this->agent)
        ->delete(route('contacts.destroy', $this->contact))
        ->assertRedirect(route('contacts.index'));

    expect(Contact::query()->find($this->contact->getKey()))->toBeNull();
});

it('adds a note to a contact with the current agent as author', function (): void {
    $this->actingAs($this->agent)
        ->post(route('contacts.notes.store', $this->contact), [
            'content' => '  Calling back tomorrow  ',
        ])
        ->assertRedirect();

    $note = $this->contact->notes()->firstOrFail();

    expect($note->content)->toBe('Calling back tomorrow')
        ->and($note->user_id)->toBe($this->agent->getKey())
        ->and($note->account_id)->toBe($this->account->getKey());

    $this->actingAs($this->agent)
        ->post(route('contacts.notes.store', $this->contact), [
            'content' => '   ',
        ])
        ->assertSessionHasErrors('content');
});

it('keeps contacts scoped to the current workspace', function (): void {
    $otherAccount = Account::factory()->create();
    $foreignContact = Contact::factory()->create([
        'account_id' => $otherAccount->getKey(),
        'name' => 'Foreign Contact',
    ]);
    $foreignConversation = Conversation::factory()->create([
        'account_id' => $otherAccount->getKey(),
        'contact_id' => $foreignContact->getKey(),
    ]);

    $this->actingAs($this->agent)
        ->get(route('contacts.show', $foreignContact))
        ->assertNotFound();

    $this->actingAs($this->agent)
        ->patch(route('contacts.update', $foreignContact), ['name' => 'Stolen'])
        ->assertNotFound();

    $this->actingAs($this->agent)
        ->patch(route('contacts.block', $foreignContact), ['blocked' => true])
        ->assertNotFound();

    $this->actingAs($this->agent)
        ->post(route('contacts.notes.store', $foreignContact), ['content' => 'Nope'])
        ->assertNotFound();

    $this->actingAs($this->agent)
        ->delete(route('contacts.destroy', $foreignContact))
        ->assertNotFound();

    $this->actingAs($this->agent)
        ->get(route('inbox', ['conversation' => $foreignConversation->getKey()]))
        ->assertNotFound();

    expect($foreignContact->fresh())
        ->not->toBeNull()
        ->name->toBe('Foreign Contact')
        ->blocked->toBeFalse();

    expect(Note::query()->withoutGlobalScopes()->count())->toBe(0);
});
