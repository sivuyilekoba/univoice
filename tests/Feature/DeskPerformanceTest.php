<?php

use App\Models\Account;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Inbox;
use App\Models\User;
use App\Services\Messages\MessageBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->account = Account::factory()->create();
    $this->inbox = Inbox::factory()->create(['account_id' => $this->account->getKey()]);
    $this->agent = User::factory()->agentOf($this->account)->create();
    $this->inbox->members()->attach($this->agent->getKey());
    $this->contact = Contact::factory()->create(['account_id' => $this->account->getKey()]);
});

function performanceConversation(Inbox $inbox, Contact $contact, array $attributes = []): Conversation
{
    return Conversation::factory()
        ->forInbox($inbox)
        ->forContact($contact)
        ->create($attributes);
}

it('creates the composite indexes backing desk queries', function (): void {
    $expected = [
        'inbox_members' => 'inbox_members_user_inbox_index',
        'team_members' => 'team_members_user_team_index',
        'contact_inboxes' => 'contact_inboxes_contact_inbox_index',
        'contacts' => 'contacts_account_activity_index',
        'conversations' => 'conversations_account_activity_index',
        'messages' => 'messages_conversation_unread_index',
        'attachments' => 'attachments_account_message_index',
        'notes' => 'notes_contact_index',
        'conversation_labels' => 'conversation_labels_label_index',
    ];

    foreach ($expected as $table => $index) {
        expect(collect(Schema::getIndexes($table))->pluck('name'))
            ->toContain($index);
    }
});

it('keeps the desk render query count flat as the list grows', function (): void {
    $conversation = performanceConversation($this->inbox, $this->contact);

    app(MessageBuilder::class)->incoming(
        $conversation,
        $this->contact,
        'Do you ship internationally?',
    );

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->actingAs($this->agent)
        ->get(route('inbox', ['conversation' => $conversation->getKey()]))
        ->assertOk();

    $baseline = count(DB::getQueryLog());

    Conversation::factory()
        ->forInbox($this->inbox)
        ->forContact($this->contact)
        ->count(10)
        ->create();

    DB::flushQueryLog();

    $this->actingAs($this->agent)
        ->get(route('inbox', ['conversation' => $conversation->getKey()]))
        ->assertOk();

    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual($baseline + 3);

    DB::disableQueryLog();
});

it('skips unrequested desk props on partial reloads', function (): void {
    $conversation = performanceConversation($this->inbox, $this->contact);
    $version = hash_file('xxh128', public_path('build/manifest.json'));

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->actingAs($this->agent)
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $version,
            'X-Inertia-Partial-Component' => 'agent/Inbox',
            'X-Inertia-Partial-Data' => 'conversations,counts',
        ])
        ->get(route('inbox', ['conversation' => $conversation->getKey()]));

    $response->assertOk()
        ->assertJsonPath('component', 'agent/Inbox')
        ->assertJsonPath('props.conversations.total', 1);

    expect($response->json('props'))
        ->not->toHaveKeys([
            'activeId',
            'thread',
            'activeContact',
            'members',
            'teams',
            'labels',
            'cannedResponses',
        ]);

    $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");

    expect($queries)
        ->not->toContain('from "canned_responses"')
        ->not->toContain('from "teams"')
        ->not->toContain('from "notes"');

    DB::disableQueryLog();
});
