<?php

use App\Enums\AttachmentFileType;
use App\Enums\ConversationStatus;
use App\Enums\MessageType;
use App\Models\Account;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Inbox;
use App\Models\Label;
use App\Models\Team;
use App\Models\User;
use App\Services\Messages\MessageBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->account = Account::factory()->create();
    $this->inbox = Inbox::factory()->create(['account_id' => $this->account->getKey()]);
    $this->agent = User::factory()->agentOf($this->account)->create();
    $this->inbox->members()->attach($this->agent->getKey());
    $this->contact = Contact::factory()->create(['account_id' => $this->account->getKey()]);
    $this->conversation = Conversation::factory()
        ->forInbox($this->inbox)
        ->forContact($this->contact)
        ->create();
});

it('sends a public reply and stamps the first reply', function (): void {
    $this->actingAs($this->agent)
        ->post(route('conversations.messages', $this->conversation), [
            'content' => 'Hello, how can I help?',
        ])
        ->assertRedirect();

    $message = $this->conversation->messages()->latest('id')->first();

    expect($message->message_type)->toBe(MessageType::Outgoing)
        ->and($message->private)->toBeFalse()
        ->and($message->sender_id)->toBe($this->agent->getKey())
        ->and($message->content)->toBe('Hello, how can I help?');

    $this->conversation->refresh();

    expect($this->conversation->first_reply_created_at)->not->toBeNull()
        ->and($this->conversation->waiting_since)->toBeNull();
});

it('stores a private note without stamping the first reply', function (): void {
    $this->actingAs($this->agent)
        ->post(route('conversations.messages', $this->conversation), [
            'content' => 'Customer is on the enterprise plan',
            'private' => true,
        ])
        ->assertRedirect();

    $message = $this->conversation->messages()->latest('id')->first();

    expect($message->message_type)->toBe(MessageType::Outgoing)
        ->and($message->private)->toBeTrue();

    $this->conversation->refresh();

    expect($this->conversation->first_reply_created_at)->toBeNull()
        ->and($this->conversation->waiting_since)->not->toBeNull();
});

it('rejects a message with neither content nor attachments', function (): void {
    $this->actingAs($this->agent)
        ->post(route('conversations.messages', $this->conversation), ['content' => ''])
        ->assertSessionHasErrors('content');

    expect($this->conversation->messages()->count())->toBe(0);
});

it('stores uploaded attachments on the public disk', function (): void {
    Storage::fake('public');

    $this->actingAs($this->agent)
        ->post(route('conversations.messages', $this->conversation), [
            'content' => 'Here is the screenshot',
            'attachments' => [UploadedFile::fake()->image('screenshot.png')],
        ])
        ->assertRedirect();

    $message = $this->conversation->messages()->latest('id')->first();
    $attachment = $message->attachments()->first();

    expect($message->attachments()->count())->toBe(1)
        ->and($attachment->file_type)->toBe(AttachmentFileType::Image)
        ->and($attachment->getAttribute('file_path'))->not->toBeNull();

    Storage::disk('public')->assertExists($attachment->file_path);
});

it('changes the conversation status and records the activity', function (): void {
    $this->actingAs($this->agent)
        ->patch(route('conversations.status', $this->conversation), [
            'status' => 'resolved',
        ])
        ->assertRedirect();

    $this->conversation->refresh();
    $activity = $this->conversation->messages()->latest('id')->first();

    expect($this->conversation->status)->toBe(ConversationStatus::Resolved)
        ->and($this->conversation->waiting_since)->toBeNull()
        ->and($activity->message_type)->toBe(MessageType::Activity)
        ->and($activity->content)->toContain('Resolved');
});

it('rejects an unknown status', function (): void {
    $this->actingAs($this->agent)
        ->patch(route('conversations.status', $this->conversation), [
            'status' => 'deleted',
        ])
        ->assertSessionHasErrors('status');
});

it('assigns the conversation to an agent and a team', function (): void {
    $teammate = User::factory()->agentOf($this->account)->create();
    $team = Team::factory()->create(['account_id' => $this->account->getKey()]);

    $this->actingAs($this->agent)
        ->patch(route('conversations.assignee', $this->conversation), [
            'assignee_id' => $teammate->getKey(),
        ])
        ->assertRedirect();

    $this->actingAs($this->agent)
        ->patch(route('conversations.assignee', $this->conversation), [
            'team_id' => $team->getKey(),
        ])
        ->assertRedirect();

    $this->conversation->refresh();

    expect($this->conversation->assignee_id)->toBe($teammate->getKey())
        ->and($this->conversation->team_id)->toBe($team->getKey())
        ->and(
            $this->conversation->messages()
                ->where('message_type', MessageType::Activity)
                ->count(),
        )->toBe(2);
});

it('refuses to assign someone from another workspace', function (): void {
    $stranger = User::factory()->agentOf(Account::factory()->create())->create();

    $this->actingAs($this->agent)
        ->patch(route('conversations.assignee', $this->conversation), [
            'assignee_id' => $stranger->getKey(),
        ])
        ->assertSessionHasErrors('assignee_id');

    expect($this->conversation->fresh()->assignee_id)->toBeNull();
});

it('unassigns the conversation', function (): void {
    $this->conversation->update(['assignee_id' => $this->agent->getKey()]);

    $this->actingAs($this->agent)
        ->patch(route('conversations.assignee', $this->conversation), [
            'assignee_id' => null,
        ])
        ->assertRedirect();

    expect($this->conversation->fresh()->assignee_id)->toBeNull();
});

it('syncs labels and records the added and removed ones', function (): void {
    $billing = Label::factory()->create([
        'account_id' => $this->account->getKey(),
        'title' => 'billing',
    ]);
    $urgent = Label::factory()->create([
        'account_id' => $this->account->getKey(),
        'title' => 'urgent',
    ]);
    $this->conversation->labels()->attach($billing->getKey());

    $this->actingAs($this->agent)
        ->patch(route('conversations.labels', $this->conversation), [
            'labels' => [$urgent->getKey()],
        ])
        ->assertRedirect();

    expect($this->conversation->labels()->pluck('labels.id')->all())
        ->toBe([$urgent->getKey()]);

    $activity = $this->conversation->messages()
        ->where('message_type', MessageType::Activity)
        ->pluck('content');

    expect($activity->contains('Added label urgent'))->toBeTrue()
        ->and($activity->contains('Removed label billing'))->toBeTrue();
});

it('rejects labels from another workspace', function (): void {
    $foreign = Label::factory()->create([
        'account_id' => Account::factory()->create()->getKey(),
    ]);

    $this->actingAs($this->agent)
        ->patch(route('conversations.labels', $this->conversation), [
            'labels' => [$foreign->getKey()],
        ])
        ->assertSessionHasErrors('labels.0');
});

it('marks the conversation as seen for the current agent', function (): void {
    app(MessageBuilder::class)->incoming($this->conversation, $this->contact, 'Any update?');

    expect($this->conversation->fresh()->unreadCountFor($this->agent))->toBe(1);

    $this->actingAs($this->agent)
        ->post(route('conversations.seen', $this->conversation))
        ->assertRedirect();

    expect($this->conversation->fresh()->unreadCountFor($this->agent))->toBe(0);
});

it('does not let agents outside the inbox act on the conversation', function (): void {
    $outsider = User::factory()->agentOf($this->account)->create();

    $endpoints = [
        ['post', route('conversations.messages', $this->conversation), ['content' => 'Hi']],
        ['patch', route('conversations.status', $this->conversation), ['status' => 'resolved']],
        ['patch', route('conversations.assignee', $this->conversation), ['assignee_id' => $outsider->getKey()]],
        ['patch', route('conversations.labels', $this->conversation), ['labels' => []]],
        ['post', route('conversations.seen', $this->conversation), []],
    ];

    foreach ($endpoints as [$method, $url, $payload]) {
        $this->actingAs($outsider)->{$method}($url, $payload)->assertForbidden();
    }

    expect($this->conversation->messages()->count())->toBe(0);
});

it('rejects users who do not belong to the workspace', function (): void {
    $this->actingAs(User::factory()->create())
        ->post(route('conversations.messages', $this->conversation), [
            'content' => 'Hi',
        ])
        ->assertForbidden();
});
