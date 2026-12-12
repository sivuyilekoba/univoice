<?php

use App\Models\Account;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Inbox;
use App\Support\CurrentAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function conversationFor(Account $account): Conversation
{
    $inbox = Inbox::factory()->create(['account_id' => $account->getKey()]);
    $contact = Contact::factory()->create(['account_id' => $account->getKey()]);

    return Conversation::factory()
        ->forInbox($inbox)
        ->forContact($contact)
        ->create();
}

it('scopes conversations to the current account', function () {
    $accountA = Account::factory()->create();
    $accountB = Account::factory()->create();

    $conversationA = conversationFor($accountA);
    $conversationB = conversationFor($accountB);

    CurrentAccount::set($accountA);

    expect(Conversation::query()->pluck('id')->all())->toBe([$conversationA->getKey()])
        ->and(Conversation::query()->find($conversationB->getKey()))->toBeNull();

    CurrentAccount::set($accountB);

    expect(Conversation::query()->pluck('id')->all())->toBe([$conversationB->getKey()]);

    CurrentAccount::forget();

    expect(Conversation::query()->count())->toBe(2);
});

it('fills the account id from the current account on create', function () {
    $account = Account::factory()->create();
    $inbox = Inbox::factory()->create(['account_id' => $account->getKey()]);
    $contact = Contact::factory()->create(['account_id' => $account->getKey()]);

    CurrentAccount::set($account);

    $conversation = Conversation::query()->create([
        'inbox_id' => $inbox->getKey(),
        'contact_id' => $contact->getKey(),
        'uuid' => (string) Str::uuid(),
        'display_id' => 99,
        'last_activity_at' => now(),
    ]);

    expect($conversation->account_id)->toBe($account->getKey());
});
