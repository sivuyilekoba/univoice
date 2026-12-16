<?php

use App\Models\Account;
use App\Models\CannedResponse;
use App\Models\Inbox;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->account = Account::factory()->create();
    $this->admin = User::factory()->administratorOf($this->account)->create();
    $this->agent = User::factory()->agentOf($this->account)->create();
});

it('lists canned responses ordered by short code', function (): void {
    CannedResponse::factory()->create([
        'account_id' => $this->account->getKey(),
        'short_code' => 'refund',
        'content' => 'We will refund you.',
    ]);
    CannedResponse::factory()->create([
        'account_id' => $this->account->getKey(),
        'short_code' => 'greeting',
        'content' => 'Hello!',
    ]);

    $this->actingAs($this->admin)
        ->get(route('settings.canned-responses.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agent/settings/CannedResponses')
            ->has('cannedResponses', 2)
            ->where('cannedResponses.0.short_code', 'greeting')
            ->where('cannedResponses.0.content', 'Hello!')
            ->where('cannedResponses.1.short_code', 'refund'));
});

it('creates a canned response with a normalized short code', function (): void {
    $this->actingAs($this->admin)
        ->post(route('settings.canned-responses.store'), [
            'short_code' => '  Refund_Request  ',
            'content' => 'We have processed your refund.',
        ])
        ->assertRedirect();

    $response = CannedResponse::query()->where('short_code', 'refund_request')->firstOrFail();

    expect($response->account_id)->toBe($this->account->getKey())
        ->and($response->content)->toBe('We have processed your refund.');
});

it('validates short code format and workspace uniqueness', function (): void {
    CannedResponse::factory()->create([
        'account_id' => $this->account->getKey(),
        'short_code' => 'greeting',
    ]);

    $this->actingAs($this->admin)
        ->post(route('settings.canned-responses.store'), [
            'short_code' => 'greeting',
            'content' => 'Duplicate',
        ])
        ->assertSessionHasErrors('short_code');

    $this->actingAs($this->admin)
        ->post(route('settings.canned-responses.store'), [
            'short_code' => 'not valid!',
            'content' => 'Bad code',
        ])
        ->assertSessionHasErrors('short_code');

    $this->actingAs($this->admin)
        ->post(route('settings.canned-responses.store'), [
            'short_code' => 'empty',
            'content' => '',
        ])
        ->assertSessionHasErrors('content');
});

it('updates and deletes a canned response', function (): void {
    $response = CannedResponse::factory()->create([
        'account_id' => $this->account->getKey(),
        'short_code' => 'greeting',
        'content' => 'Hello!',
    ]);

    $this->actingAs($this->admin)
        ->patch(route('settings.canned-responses.update', $response), [
            'short_code' => 'Welcome',
            'content' => 'Welcome to Univoice!',
        ])
        ->assertRedirect();

    expect($response->fresh())
        ->short_code->toBe('welcome')
        ->content->toBe('Welcome to Univoice!');

    $this->actingAs($this->admin)
        ->delete(route('settings.canned-responses.destroy', $response))
        ->assertRedirect();

    expect(CannedResponse::query()->find($response->getKey()))->toBeNull();
});

it('does not let an administrator touch another workspace canned response', function (): void {
    $foreign = CannedResponse::factory()->create(['short_code' => 'foreign']);

    $this->actingAs($this->admin)
        ->patch(route('settings.canned-responses.update', $foreign), ['content' => 'Stolen'])
        ->assertNotFound();

    $this->actingAs($this->admin)
        ->delete(route('settings.canned-responses.destroy', $foreign))
        ->assertNotFound();

    expect($foreign->fresh()->content)->not->toBe('Stolen');
});

it('feeds saved short codes to the agent composer for lookup', function (): void {
    $inbox = Inbox::factory()->create(['account_id' => $this->account->getKey()]);
    $inbox->members()->attach($this->agent->getKey());

    $this->actingAs($this->admin)
        ->post(route('settings.canned-responses.store'), [
            'short_code' => 'refund',
            'content' => 'Your refund is on its way.',
        ])
        ->assertRedirect();

    $this->actingAs($this->agent)
        ->get(route('inbox'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('cannedResponses.0.short_code', 'refund')
            ->where('cannedResponses.0.content', 'Your refund is on its way.'));
});
