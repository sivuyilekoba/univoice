<?php

use App\Enums\AccountRole;
use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->account = Account::factory()->create();
    $this->admin = User::factory()->administratorOf($this->account)->create();
    $this->agent = User::factory()->agentOf($this->account)->create();
});

it('lists only members of the current workspace', function (): void {
    $otherAccount = Account::factory()->create();
    $foreign = User::factory()->agentOf($otherAccount)->create();

    $response = $this->actingAs($this->admin)
        ->get(route('settings.members.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agent/settings/Members')
            ->has('members', 2));

    $members = collect($response->viewData('page')['props']['members']);

    expect($members->pluck('id')->all())
        ->toContain($this->admin->getKey(), $this->agent->getKey())
        ->not->toContain($foreign->getKey());
});

it('allows an administrator to add an agent', function (): void {
    $this->actingAs($this->admin)
        ->post(route('settings.members.store'), [
            'name' => 'Grace Hopper',
            'email' => 'grace@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'agent',
        ])
        ->assertRedirect();

    $created = User::query()
        ->where('email', 'grace@example.test')
        ->firstOrFail();

    expect(Hash::check('password', $created->password))->toBeTrue();
    expect($created->email_verified_at)->not->toBeNull();
    expect($created->accountUserFor($this->account)?->role)->toBe(AccountRole::Agent);
});

it('allows an administrator to add another administrator', function (): void {
    $this->actingAs($this->admin)
        ->post(route('settings.members.store'), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'administrator',
        ])
        ->assertRedirect();

    $created = User::query()
        ->where('email', 'ada@example.test')
        ->firstOrFail();

    expect($created->accountUserFor($this->account)?->role)->toBe(AccountRole::Administrator);
});

it('rejects invalid new member details', function (): void {
    User::factory()->agentOf($this->account)->create([
        'email' => 'taken@example.test',
    ]);

    $this->actingAs($this->admin)
        ->post(route('settings.members.store'), [
            'name' => '',
            'email' => 'taken@example.test',
            'password' => 'short',
            'password_confirmation' => 'different',
            'role' => 'owner',
        ])
        ->assertSessionHasErrors(['name', 'email', 'password', 'role']);

    expect(User::query()->count())->toBe(3);
});

it('allows an administrator to promote an agent', function (): void {
    $this->actingAs($this->admin)
        ->patch(route('settings.members.update', $this->agent), [
            'role' => 'administrator',
        ])
        ->assertRedirect();

    expect($this->agent->accountUserFor($this->account)->role)->toBe(AccountRole::Administrator);
});

it('prevents demoting the last administrator', function (): void {
    $this->actingAs($this->admin)
        ->patch(route('settings.members.update', $this->admin), [
            'role' => 'agent',
        ])
        ->assertSessionHasErrors('role');

    expect($this->admin->accountUserFor($this->account)->role)->toBe(AccountRole::Administrator);
});

it('allows demoting an administrator when another administrator remains', function (): void {
    $second = User::factory()->administratorOf($this->account)->create();

    $this->actingAs($this->admin)
        ->patch(route('settings.members.update', $second), [
            'role' => 'agent',
        ])
        ->assertRedirect();

    expect($second->accountUserFor($this->account)->role)->toBe(AccountRole::Agent);
});

it('rejects invalid roles and users from another workspace', function (): void {
    $foreign = User::factory()->agentOf(Account::factory()->create())->create();

    $this->actingAs($this->admin)
        ->patch(route('settings.members.update', $this->agent), [
            'role' => 'owner',
        ])
        ->assertSessionHasErrors('role');

    $this->actingAs($this->admin)
        ->patch(route('settings.members.update', $foreign), [
            'role' => 'administrator',
        ])
        ->assertNotFound();

    expect($foreign->accountUserFor($foreign->accountUsers()->first()->account_id)->isAdministrator())->toBeFalse();
});
