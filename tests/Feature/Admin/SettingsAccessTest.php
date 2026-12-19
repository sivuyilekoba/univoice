<?php

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->account = Account::factory()->create(['name' => 'Univoice']);
    $this->admin = User::factory()->administratorOf($this->account)->create();
    $this->agent = User::factory()->agentOf($this->account)->create();
});

it('renders every settings page for an administrator', function (string $routeName, string $component): void {
    $this->actingAs($this->admin)
        ->get(route($routeName))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('workspace.name', 'Univoice')
            ->where('workspace.is_administrator', true));
})->with([
    ['settings.inboxes.index', 'agent/settings/Inboxes'],
    ['settings.members.index', 'agent/settings/Members'],
    ['settings.teams.index', 'agent/settings/Teams'],
    ['settings.labels.index', 'agent/settings/Labels'],
    ['settings.canned-responses.index', 'agent/settings/CannedResponses'],
    ['settings.ai.index', 'agent/settings/Ai'],
]);

it('forbids agents from opening settings pages', function (string $routeName): void {
    $this->actingAs($this->agent)
        ->get(route($routeName))
        ->assertForbidden();
})->with([
    'settings.inboxes.index',
    'settings.members.index',
    'settings.teams.index',
    'settings.labels.index',
    'settings.canned-responses.index',
    'settings.ai.index',
]);

it('forbids agents from mutating settings', function (): void {
    $this->actingAs($this->agent)
        ->post(route('settings.labels.store'), [
            'title' => 'nope',
            'color' => '#112233',
        ])
        ->assertForbidden();

    $this->actingAs($this->agent)
        ->post(route('settings.canned-responses.store'), [
            'short_code' => 'nope',
            'content' => 'Nope',
        ])
        ->assertForbidden();

    $this->actingAs($this->agent)
        ->post(route('settings.teams.store'), ['name' => 'Nope'])
        ->assertForbidden();

    $this->actingAs($this->agent)
        ->patch(route('settings.ai.update'), ['api_key' => 'sk-or-v1-agent-key-1234'])
        ->assertForbidden();

    $this->actingAs($this->agent)
        ->post(route('settings.ai.test'))
        ->assertForbidden();

    $this->actingAs($this->agent)
        ->post(route('settings.inboxes.store'), ['name' => 'Nope'])
        ->assertForbidden();

    $this->actingAs($this->agent)
        ->post(route('settings.members.store'), [
            'name' => 'Nope',
            'email' => 'nope@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'agent',
        ])
        ->assertForbidden();
});

it('forbids users who do not belong to a workspace', function (): void {
    $stranger = User::factory()->create();

    $this->actingAs($stranger)
        ->get(route('settings.inboxes.index'))
        ->assertForbidden();
});

it('redirects guests to the login page', function (): void {
    $this->get(route('settings.inboxes.index'))
        ->assertRedirect(route('login'));

    $this->get(route('contacts.index'))
        ->assertRedirect(route('login'));
});
