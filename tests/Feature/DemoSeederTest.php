<?php

use App\Enums\ConversationStatus;
use App\Models\Account;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\User;

test('demo seeder creates a realistic workspace that can be logged into', function () {
    $this->seed();
    $this->seed();

    $account = Account::query()->where('slug', 'univoice')->sole();

    expect(Contact::query()->where('account_id', $account->getKey())->count())->toBe(8)
        ->and(Conversation::query()->where('account_id', $account->getKey())->count())->toBe(8)
        ->and(Conversation::query()->where('account_id', $account->getKey())->where('status', ConversationStatus::Open)->count())->toBe(3)
        ->and(Conversation::query()->where('account_id', $account->getKey())->where('status', ConversationStatus::Pending)->count())->toBe(2)
        ->and(Conversation::query()->where('account_id', $account->getKey())->where('status', ConversationStatus::Resolved)->count())->toBe(2)
        ->and(Conversation::query()->where('account_id', $account->getKey())->where('status', ConversationStatus::Snoozed)->count())->toBe(1)
        ->and(User::query()->count())->toBe(2);

    $admin = User::query()->where('email', 'admin@univoice.test')->sole();
    $agent = User::query()->where('email', 'agent@univoice.test')->sole();

    expect($admin->isAdministratorOf($account))->toBeTrue()
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and($agent->accountUserFor($account)?->isAdministrator())->toBeFalse()
        ->and($agent->email_verified_at)->not->toBeNull();

    $this->post(route('login.store'), [
        'email' => 'admin@univoice.test',
        'password' => 'Univoice@2026',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($admin);
    $this->get(route('inbox'))->assertOk();

    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'email' => 'agent@univoice.test',
        'password' => 'Univoice@2026',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($agent);
    $this->get(route('inbox'))->assertOk();
});
