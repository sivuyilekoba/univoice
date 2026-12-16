<?php

use App\Enums\ConversationStatus;
use App\Enums\MessageType;
use App\Models\Account;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Inbox;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->account = Account::factory()->create();
    $this->inbox = Inbox::factory()
        ->for($this->account)
        ->webWidget([
            'pre_chat_form_enabled' => true,
            'pre_chat_form_options' => ['require_email' => true],
        ])
        ->create(['name' => 'Website']);
    $this->token = (string) $this->inbox->webWidget()->website_token;
    $this->agent = User::factory()->agentOf($this->account)->create();
    $this->inbox->members()->attach($this->agent->getKey());
    $this->contact = Contact::factory()->create([
        'account_id' => $this->account->getKey(),
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);
});

it('blocking a contact resolves every open conversation and records activity', function (): void {
    $open = Conversation::factory()->forInbox($this->inbox)->forContact($this->contact)->create();
    $pending = Conversation::factory()->forInbox($this->inbox)->forContact($this->contact)->create([
        'status' => ConversationStatus::Pending,
        'waiting_since' => now(),
    ]);
    $snoozed = Conversation::factory()->forInbox($this->inbox)->forContact($this->contact)->create([
        'status' => ConversationStatus::Snoozed,
        'waiting_since' => now(),
    ]);
    $resolved = Conversation::factory()
        ->forInbox($this->inbox)
        ->forContact($this->contact)
        ->resolved()
        ->create();

    $this->actingAs($this->agent)
        ->patch(route('contacts.block', $this->contact), ['blocked' => true])
        ->assertRedirect();

    expect($this->contact->fresh()->isBlocked())->toBeTrue();

    foreach ([$open, $pending, $snoozed] as $conversation) {
        $conversation->refresh();

        expect($conversation->status)->toBe(ConversationStatus::Resolved)
            ->and($conversation->waiting_since)->toBeNull()
            ->and(
                $conversation->messages()
                    ->where('message_type', MessageType::Activity)
                    ->where('content', 'like', '%Resolved%')
                    ->exists(),
            )->toBeTrue();
    }

    $resolved->refresh();

    expect($resolved->status)->toBe(ConversationStatus::Resolved)
        ->and(
            $resolved->messages()
                ->where('message_type', MessageType::Activity)
                ->count(),
        )->toBe(0);
});

it('unblocks a contact without reopening conversations', function (): void {
    $conversation = Conversation::factory()
        ->forInbox($this->inbox)
        ->forContact($this->contact)
        ->create();

    $this->actingAs($this->agent)
        ->patch(route('contacts.block', $this->contact), ['blocked' => true])
        ->assertRedirect();

    $this->actingAs($this->agent)
        ->patch(route('contacts.block', $this->contact), ['blocked' => false])
        ->assertRedirect();

    expect($this->contact->fresh()->isBlocked())->toBeFalse()
        ->and($conversation->fresh()->status)->toBe(ConversationStatus::Resolved);
});

it('rejects a blocked contact from starting a widget session', function (): void {
    $this->contact->update(['blocked' => true]);

    $this->post(route('widget.session', ['token' => $this->token]), [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'message' => 'Let me in',
    ])->assertForbidden();

    expect(Message::query()->count())->toBe(0);
});

it('rejects widget messages from a contact blocked mid-session', function (): void {
    $this->post(route('widget.session', ['token' => $this->token]), [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'message' => 'First question',
    ])->assertRedirect();

    $this->contact->refresh()->update(['blocked' => true]);

    $this->postJson(route('widget.messages.store', ['token' => $this->token]), [
        'content' => 'Blocked follow-up',
    ])->assertForbidden();

    $this->getJson(route('widget.messages.index', ['token' => $this->token]))
        ->assertForbidden();

    expect(Message::query()->where('content', 'Blocked follow-up')->exists())->toBeFalse();
});
