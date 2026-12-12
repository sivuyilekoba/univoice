<?php

use App\Models\Account;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Inbox;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->account = Account::factory()->create();
    $this->inbox = Inbox::factory()->create(['account_id' => $this->account->getKey()]);
    $this->contact = Contact::factory()->create(['account_id' => $this->account->getKey()]);

    $this->conversation = Conversation::factory()
        ->forInbox($this->inbox)
        ->forContact($this->contact)
        ->create();

    $this->administrator = User::factory()->administratorOf($this->account)->create();
    $this->agent = User::factory()->agentOf($this->account)->create();
    $this->agentOutsideInbox = User::factory()->agentOf($this->account)->create();

    $this->inbox->members()->attach($this->agent->getKey());
});

it('lets administrators see every conversation in the account', function () {
    expect($this->administrator->can('view', $this->conversation))->toBeTrue();
});

it('lets inbox members see their inbox conversations', function () {
    expect($this->agent->can('view', $this->conversation))->toBeTrue();
});

it('hides conversations from agents outside the inbox', function () {
    expect($this->agentOutsideInbox->can('view', $this->conversation))->toBeFalse();
});

it('rejects users from another account', function () {
    $stranger = User::factory()
        ->administratorOf(Account::factory()->create())
        ->create();

    expect($stranger->can('view', $this->conversation))->toBeFalse();
});

it('only allows administrators to delete conversations', function () {
    expect($this->administrator->can('delete', $this->conversation))->toBeTrue()
        ->and($this->agent->can('delete', $this->conversation))->toBeFalse();
});
