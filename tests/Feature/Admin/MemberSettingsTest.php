<?php

use App\Enums\AccountRole;
use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
