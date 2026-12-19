<?php

use App\Models\Account;
use App\Models\User;
use App\Services\Ai\AiSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->account = Account::factory()->create([
        'name' => 'Univoice',
        'settings' => ['branding' => ['color' => '#123456']],
    ]);
    $this->admin = User::factory()->administratorOf($this->account)->create();
    $this->agent = User::factory()->agentOf($this->account)->create();
});

it('shows the AI settings page as not configured by default', function (): void {
    $this->actingAs($this->admin)
        ->get(route('settings.ai.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agent/settings/Ai')
            ->where('configured', false)
            ->where('keyHint', null)
            ->where('model', 'openrouter/free'));
});

it('stores the API key encrypted and preserves other account settings', function (): void {
    $key = 'sk-or-v1-test-secret-key-9876';

    $this->actingAs($this->admin)
        ->patch(route('settings.ai.update'), ['api_key' => "  {$key}  "])
        ->assertRedirect();

    $account = $this->account->fresh();
    $stored = data_get($account->settings, 'ai.api_key');

    expect($stored)->toBeString()
        ->and($stored)->not->toBe($key)
        ->and($stored)->not->toContain($key)
        ->and(Crypt::decryptString($stored))->toBe($key)
        ->and(data_get($account->settings, 'ai.hint'))->toBe('9876')
        ->and(data_get($account->settings, 'branding.color'))->toBe('#123456')
        ->and(app(AiSettings::class)->apiKey($account))->toBe($key);

    $response = $this->actingAs($this->admin)
        ->get(route('settings.ai.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agent/settings/Ai')
            ->where('configured', true)
            ->where('keyHint', '9876')
            ->where('model', 'openrouter/free'));

    $response->assertDontSee($key);
});

it('replaces an existing key with a newly pasted one', function (): void {
    $settings = app(AiSettings::class);

    $settings->store($this->account, 'sk-or-v1-first-key-1111');
    $settings->store($this->account->fresh(), 'sk-or-v1-second-key-2222');

    $account = $this->account->fresh();

    expect($settings->apiKey($account))->toBe('sk-or-v1-second-key-2222')
        ->and($settings->hint($account))->toBe('2222');
});

it('validates the pasted API key', function (): void {
    $this->actingAs($this->admin)
        ->patch(route('settings.ai.update'), ['api_key' => '   '])
        ->assertSessionHasErrors('api_key');

    $this->actingAs($this->admin)
        ->patch(route('settings.ai.update'), ['api_key' => 'short'])
        ->assertSessionHasErrors('api_key');

    expect(app(AiSettings::class)->isConfigured($this->account->fresh()))->toBeFalse();
});

it('removes the API key while preserving other account settings', function (): void {
    app(AiSettings::class)->store($this->account, 'sk-or-v1-test-secret-key-9876');

    $this->actingAs($this->admin)
        ->delete(route('settings.ai.destroy'))
        ->assertRedirect();

    $account = $this->account->fresh();

    expect(data_get($account->settings, 'ai'))->toBeNull()
        ->and(data_get($account->settings, 'branding.color'))->toBe('#123456')
        ->and(app(AiSettings::class)->isConfigured($account))->toBeFalse();

    $this->actingAs($this->admin)
        ->get(route('settings.ai.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('configured', false)
            ->where('keyHint', null));
});

it('treats an unreadable stored key as not configured', function (): void {
    $this->account->forceFill([
        'settings' => ['ai' => ['api_key' => 'not-a-valid-ciphertext']],
    ])->save();

    $this->actingAs($this->admin)
        ->get(route('settings.ai.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('configured', false)
            ->where('keyHint', null));
});

it('forbids agents from managing AI settings', function (): void {
    $this->actingAs($this->agent)
        ->get(route('settings.ai.index'))
        ->assertForbidden();

    $this->actingAs($this->agent)
        ->patch(route('settings.ai.update'), ['api_key' => 'sk-or-v1-agent-key-1234'])
        ->assertForbidden();

    $this->actingAs($this->agent)
        ->delete(route('settings.ai.destroy'))
        ->assertForbidden();

    expect(app(AiSettings::class)->isConfigured($this->account->fresh()))->toBeFalse();
});
