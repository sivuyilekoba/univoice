<?php

use App\Models\Account;
use App\Models\Conversation;
use App\Models\Label;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->account = Account::factory()->create();
    $this->admin = User::factory()->administratorOf($this->account)->create();
    $this->agent = User::factory()->agentOf($this->account)->create();
});

it('lists labels with conversation counts', function (): void {
    $label = Label::factory()->create([
        'account_id' => $this->account->getKey(),
        'title' => 'billing',
        'color' => '#112233',
        'description' => 'Invoice questions',
    ]);
    $conversation = Conversation::factory()->create([
        'account_id' => $this->account->getKey(),
    ]);
    $conversation->labels()->attach($label->getKey());

    $this->actingAs($this->admin)
        ->get(route('settings.labels.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agent/settings/Labels')
            ->has('labels', 1)
            ->where('labels.0.id', $label->getKey())
            ->where('labels.0.title', 'billing')
            ->where('labels.0.color', '#112233')
            ->where('labels.0.description', 'Invoice questions')
            ->where('labels.0.conversations_count', 1));
});

it('creates a label with a trimmed title', function (): void {
    $this->actingAs($this->admin)
        ->post(route('settings.labels.store'), [
            'title' => '  VIP  ',
            'color' => '#ABCDEF',
            'description' => '  Priority customers  ',
        ])
        ->assertRedirect();

    $label = Label::query()->where('title', 'VIP')->firstOrFail();

    expect($label->account_id)->toBe($this->account->getKey())
        ->and($label->color)->toBe('#ABCDEF')
        ->and($label->description)->toBe('Priority customers');
});

it('validates label fields and workspace unique titles', function (): void {
    Label::factory()->create([
        'account_id' => $this->account->getKey(),
        'title' => 'billing',
    ]);

    $this->actingAs($this->admin)
        ->post(route('settings.labels.store'), [
            'title' => 'billing',
            'color' => 'blue',
        ])
        ->assertSessionHasErrors(['title', 'color']);
});

it('updates and deletes a label', function (): void {
    $label = Label::factory()->create([
        'account_id' => $this->account->getKey(),
        'title' => 'billing',
    ]);
    $conversation = Conversation::factory()->create([
        'account_id' => $this->account->getKey(),
    ]);
    $conversation->labels()->attach($label->getKey());

    $this->actingAs($this->admin)
        ->patch(route('settings.labels.update', $label), [
            'title' => 'payments',
            'color' => '#ff0000',
            'description' => 'Updated',
        ])
        ->assertRedirect();

    expect($label->fresh())
        ->title->toBe('payments')
        ->color->toBe('#ff0000')
        ->description->toBe('Updated');

    $this->actingAs($this->admin)
        ->delete(route('settings.labels.destroy', $label))
        ->assertRedirect();

    expect(Label::query()->find($label->getKey()))->toBeNull()
        ->and($conversation->labels()->count())->toBe(0);
});

it('does not let an administrator touch another workspace label', function (): void {
    $foreign = Label::factory()->create(['title' => 'foreign']);

    $this->actingAs($this->admin)
        ->patch(route('settings.labels.update', $foreign), ['title' => 'stolen'])
        ->assertNotFound();

    $this->actingAs($this->admin)
        ->delete(route('settings.labels.destroy', $foreign))
        ->assertNotFound();

    expect($foreign->fresh()->title)->toBe('foreign');
});
