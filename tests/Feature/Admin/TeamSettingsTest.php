<?php

use App\Models\Account;
use App\Models\Conversation;
use App\Models\Inbox;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->account = Account::factory()->create();
    $this->admin = User::factory()->administratorOf($this->account)->create();
    $this->agent = User::factory()->agentOf($this->account)->create();
});

it('lists teams with their members', function (): void {
    $team = Team::factory()->create([
        'account_id' => $this->account->getKey(),
        'name' => 'Support',
        'description' => 'Front line',
        'allow_auto_assign' => false,
    ]);
    $team->members()->attach($this->agent->getKey());

    $this->actingAs($this->admin)
        ->get(route('settings.teams.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agent/settings/Teams')
            ->has('teams', 1)
            ->where('teams.0.id', $team->getKey())
            ->where('teams.0.name', 'Support')
            ->where('teams.0.description', 'Front line')
            ->where('teams.0.allow_auto_assign', false)
            ->where('teams.0.member_ids', [$this->agent->getKey()])
            ->has('members', 2));
});

it('creates a team with members', function (): void {
    $this->actingAs($this->admin)
        ->post(route('settings.teams.store'), [
            'name' => 'Billing',
            'description' => 'Invoices and refunds',
            'allow_auto_assign' => false,
            'member_ids' => [$this->agent->getKey()],
        ])
        ->assertRedirect();

    $team = Team::query()->where('name', 'Billing')->firstOrFail();

    expect($team->account_id)->toBe($this->account->getKey())
        ->and($team->description)->toBe('Invoices and refunds')
        ->and($team->allow_auto_assign)->toBeFalse()
        ->and($team->members()->pluck('users.id')->all())->toBe([$this->agent->getKey()]);
});

it('validates team name uniqueness inside the workspace and member membership', function (): void {
    Team::factory()->create([
        'account_id' => $this->account->getKey(),
        'name' => 'Support',
    ]);
    $foreignMember = User::factory()->agentOf(Account::factory()->create())->create();

    $this->actingAs($this->admin)
        ->post(route('settings.teams.store'), [
            'name' => 'Support',
            'member_ids' => [$foreignMember->getKey()],
        ])
        ->assertSessionHasErrors(['name', 'member_ids.0']);
});

it('updates and syncs a team', function (): void {
    $team = Team::factory()->create([
        'account_id' => $this->account->getKey(),
        'name' => 'Support',
    ]);
    $other = User::factory()->agentOf($this->account)->create();

    $this->actingAs($this->admin)
        ->patch(route('settings.teams.update', $team), [
            'name' => 'Customer Success',
            'description' => 'Renamed',
            'allow_auto_assign' => false,
            'member_ids' => [$other->getKey()],
        ])
        ->assertRedirect();

    $team->refresh();

    expect($team->name)->toBe('Customer Success')
        ->and($team->description)->toBe('Renamed')
        ->and($team->allow_auto_assign)->toBeFalse()
        ->and($team->members()->pluck('users.id')->all())->toBe([$other->getKey()]);
});

it('deletes a team and unassigns its conversations', function (): void {
    $team = Team::factory()->create([
        'account_id' => $this->account->getKey(),
        'name' => 'Support',
    ]);
    $team->members()->attach($this->agent->getKey());
    $inbox = Inbox::factory()->create(['account_id' => $this->account->getKey()]);
    $conversation = Conversation::factory()
        ->forInbox($inbox)
        ->create(['account_id' => $this->account->getKey(), 'team_id' => $team->getKey()]);

    $this->actingAs($this->admin)
        ->delete(route('settings.teams.destroy', $team))
        ->assertRedirect();

    expect(Team::query()->find($team->getKey()))->toBeNull()
        ->and($conversation->fresh()->team_id)->toBeNull();
});

it('does not let an administrator touch another workspace team', function (): void {
    $foreignTeam = Team::factory()->create(['name' => 'Foreign']);

    $this->actingAs($this->admin)
        ->patch(route('settings.teams.update', $foreignTeam), ['name' => 'Stolen'])
        ->assertNotFound();

    $this->actingAs($this->admin)
        ->delete(route('settings.teams.destroy', $foreignTeam))
        ->assertNotFound();

    expect($foreignTeam->fresh()->name)->toBe('Foreign');
});
