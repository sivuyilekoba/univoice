<?php

use App\Enums\ConversationStatus;
use App\Enums\MessageType;
use App\Models\Account;
use App\Models\Contact;
use App\Models\ContactInbox;
use App\Models\Inbox;
use App\Models\User;
use App\Services\Conversations\ConversationBuilder;
use App\Services\Conversations\ConversationStatusService;
use App\Services\Messages\MessageBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function lifecycleSetup(): array
{
    $account = Account::factory()->create();
    $inbox = Inbox::factory()->create(['account_id' => $account->getKey()]);
    $contact = Contact::factory()->create(['account_id' => $account->getKey()]);
    $contactInbox = ContactInbox::factory()->create([
        'contact_id' => $contact->getKey(),
        'inbox_id' => $inbox->getKey(),
    ]);
    $agent = User::factory()->agentOf($account)->create();

    $conversation = app(ConversationBuilder::class)->create($inbox, $contact, $contactInbox);

    return [$account, $inbox, $contact, $conversation, $agent];
}

it('opens a new conversation with a waiting time and a per-account display id', function () {
    [$account, $inbox, $contact, $conversation] = lifecycleSetup();

    expect($conversation->status)->toBe(ConversationStatus::Open)
        ->and($conversation->display_id)->toBe(1)
        ->and($conversation->waiting_since)->not->toBeNull()
        ->and($conversation->first_reply_created_at)->toBeNull();

    $second = app(ConversationBuilder::class)->create($inbox, $contact);

    expect($second->display_id)->toBe(2);
});

it('records the first human reply and clears the waiting time', function () {
    [, , , $conversation, $agent] = lifecycleSetup();

    app(MessageBuilder::class)->outgoing($conversation, $agent, 'Hello, how can I help?');

    $conversation->refresh();

    expect($conversation->first_reply_created_at)->not->toBeNull()
        ->and($conversation->waiting_since)->toBeNull()
        ->and($conversation->last_message_at)->not->toBeNull();
});

it('does not treat a private note as a reply', function () {
    [, , , $conversation, $agent] = lifecycleSetup();

    app(MessageBuilder::class)->outgoing($conversation, $agent, 'Internal note', private: true);

    $conversation->refresh();

    expect($conversation->first_reply_created_at)->toBeNull()
        ->and($conversation->waiting_since)->not->toBeNull();
});

it('reopens a resolved conversation when the customer replies', function () {
    [, , $contact, $conversation] = lifecycleSetup();

    app(ConversationStatusService::class)->update($conversation, ConversationStatus::Resolved);

    $conversation->refresh();
    expect($conversation->status)->toBe(ConversationStatus::Resolved)
        ->and($conversation->waiting_since)->toBeNull();

    app(MessageBuilder::class)->incoming($conversation, $contact, 'I still need help');

    $conversation->refresh();

    expect($conversation->status)->toBe(ConversationStatus::Open)
        ->and($conversation->waiting_since)->not->toBeNull();
});

it('writes an activity message when the status changes', function () {
    [, , , $conversation] = lifecycleSetup();

    app(ConversationStatusService::class)->update($conversation, ConversationStatus::Pending);

    $activity = $conversation->messages()->latest('id')->first();

    expect($activity->message_type)->toBe(MessageType::Activity)
        ->and($activity->content)->toContain('Pending');
});

it('counts only incoming messages as unread for an agent', function () {
    [, , $contact, $conversation, $agent] = lifecycleSetup();
    $messages = app(MessageBuilder::class);

    $messages->incoming($conversation, $contact, 'First question');
    $messages->incoming($conversation, $contact, 'Second question');

    expect($conversation->unreadCountFor($agent))->toBe(2);

    $conversation->markReadBy($agent);

    expect($conversation->fresh()->unreadCountFor($agent))->toBe(0);

    $messages->outgoing($conversation, $agent, 'Answer');

    expect($conversation->fresh()->unreadCountFor($agent))->toBe(0);
});
