<?php

use App\Models\Account;
use App\Models\Channel\WebWidget;
use App\Models\Inbox;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->account = Account::factory()->create();
    $this->admin = User::factory()->administratorOf($this->account)->create();
});

it('lists inboxes with channel-aware settings', function (): void {
    $inbox = Inbox::factory()
        ->for($this->account)
        ->webWidget([
            'widget_color' => '#123456',
            'welcome_title' => 'Hello!',
            'pre_chat_form_enabled' => true,
            'pre_chat_form_options' => ['require_email' => true],
        ])
        ->create([
            'name' => 'Website',
            'greeting_enabled' => true,
            'greeting_message' => 'Welcome aboard',
        ]);

    $this->actingAs($this->admin)
        ->get(route('settings.inboxes.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agent/settings/Inboxes')
            ->has('members')
            ->where('channelTypes.0.value', 'web_widget')
            ->where('channelTypes.0.label', 'Website widget')
            ->has('inboxes', 1)
            ->where('inboxes.0.id', $inbox->getKey())
            ->where('inboxes.0.name', 'Website')
            ->where('inboxes.0.channel_type', 'web_widget')
            ->where('inboxes.0.channel_label', 'Website')
            ->where('inboxes.0.is_web_widget', true)
            ->where('inboxes.0.greeting_enabled', true)
            ->where('inboxes.0.greeting_message', 'Welcome aboard')
            ->where('inboxes.0.web_widget.widget_color', '#123456')
            ->where('inboxes.0.web_widget.welcome_title', 'Hello!')
            ->where('inboxes.0.web_widget.require_email', true));
});

it('creates a website widget inbox with a new channel', function (): void {
    $this->actingAs($this->admin)
        ->post(route('settings.inboxes.store'), [
            'name' => 'Support Chat',
            'enable_auto_assignment' => false,
        ])
        ->assertRedirect(route('settings.inboxes.index'));

    $inbox = Inbox::query()->where('name', 'Support Chat')->firstOrFail();
    $channel = $inbox->webWidget();

    expect($inbox->account_id)->toBe($this->account->getKey())
        ->and($inbox->channel_type)->toBe(WebWidget::class)
        ->and($inbox->enable_auto_assignment)->toBeFalse()
        ->and($channel)->not->toBeNull()
        ->and($channel->website_token)->not->toBe('')
        ->and($channel->widget_color)->toBe('#2781F6');
});

it('rejects unsupported channel types when creating an inbox', function (): void {
    $this->actingAs($this->admin)
        ->post(route('settings.inboxes.store'), [
            'name' => 'Email',
            'channel_type' => 'email',
        ])
        ->assertSessionHasErrors('channel_type');

    expect(Inbox::query()->count())->toBe(0);
});

it('updates shared inbox settings, members and website widget settings', function (): void {
    $member = User::factory()->agentOf($this->account)->create();
    $inbox = Inbox::factory()->for($this->account)->webWidget()->create();

    $this->actingAs($this->admin)
        ->patch(route('settings.inboxes.update', $inbox), [
            'name' => 'Renamed website',
            'enable_auto_assignment' => false,
            'greeting_enabled' => true,
            'greeting_message' => 'Hi, how can we help?',
            'timezone' => 'Africa/Johannesburg',
            'member_ids' => [$member->getKey()],
            'website_url' => 'https://example.com',
            'widget_color' => '#0f766e',
            'welcome_title' => 'Welcome',
            'welcome_tagline' => 'We reply fast',
            'reply_time' => 'in_an_hour',
            'pre_chat_form_enabled' => true,
            'require_email' => true,
        ])
        ->assertRedirect();

    $inbox->refresh();
    $widget = $inbox->webWidget();

    expect($inbox->name)->toBe('Renamed website')
        ->and($inbox->enable_auto_assignment)->toBeFalse()
        ->and($inbox->greeting_enabled)->toBeTrue()
        ->and($inbox->greeting_message)->toBe('Hi, how can we help?')
        ->and($inbox->timezone)->toBe('Africa/Johannesburg')
        ->and($inbox->members()->pluck('users.id')->all())->toBe([$member->getKey()])
        ->and($widget->website_url)->toBe('https://example.com')
        ->and($widget->widget_color)->toBe('#0f766e')
        ->and($widget->welcome_title)->toBe('Welcome')
        ->and($widget->welcome_tagline)->toBe('We reply fast')
        ->and($widget->reply_time)->toBe('in_an_hour')
        ->and($widget->pre_chat_form_enabled)->toBeTrue()
        ->and($widget->pre_chat_form_options)->toMatchArray(['require_email' => true]);
});

it('validates inbox settings and same-workspace members', function (): void {
    $inbox = Inbox::factory()->for($this->account)->webWidget()->create();
    $foreignMember = User::factory()->agentOf(Account::factory()->create())->create();

    $this->actingAs($this->admin)
        ->patch(route('settings.inboxes.update', $inbox), [
            'widget_color' => 'red',
            'reply_time' => 'whenever',
            'member_ids' => [$foreignMember->getKey()],
        ])
        ->assertSessionHasErrors(['widget_color', 'reply_time', 'member_ids.0']);

    $this->actingAs($this->admin)
        ->post(route('settings.inboxes.store'), ['name' => ''])
        ->assertSessionHasErrors('name');
});

it('does not let an administrator update another workspace inbox', function (): void {
    $foreignInbox = Inbox::factory()->webWidget()->create();

    $this->actingAs($this->admin)
        ->patch(route('settings.inboxes.update', $foreignInbox), [
            'name' => 'Hijacked',
        ])
        ->assertNotFound();

    expect($foreignInbox->fresh()->name)->not->toBe('Hijacked');
});
