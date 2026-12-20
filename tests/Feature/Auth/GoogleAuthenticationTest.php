<?php

use App\Models\Account;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(function (): void {
    config([
        'services.google.enabled' => false,
        'services.google.client_id' => null,
        'services.google.client_secret' => null,
        'services.google.demo_account_slug' => 'univoice',
    ]);
});

function enableGoogleDemoLogin(): void
{
    config([
        'services.google.enabled' => true,
        'services.google.client_id' => 'google-client-id',
        'services.google.client_secret' => 'google-client-secret',
    ]);
}

test('login and register hide google sign in when it is not configured', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Login')
            ->where('canLoginWithGoogle', false));

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Register')
            ->where('canLoginWithGoogle', false));
});

test('login and register expose google sign in when it is configured', function () {
    enableGoogleDemoLogin();

    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Login')
            ->where('canLoginWithGoogle', true));

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Register')
            ->where('canLoginWithGoogle', true));
});

test('google oauth routes are not found when google is not configured', function () {
    $this->get(route('auth.google.redirect'))->assertNotFound();
    $this->get(route('auth.google.callback'))->assertNotFound();
});

test('google sign in stays hidden while paused even when credentials exist', function () {
    config([
        'services.google.enabled' => false,
        'services.google.client_id' => 'google-client-id',
        'services.google.client_secret' => 'google-client-secret',
    ]);

    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Login')
            ->where('canLoginWithGoogle', false));

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Register')
            ->where('canLoginWithGoogle', false));

    $this->get(route('auth.google.redirect'))->assertNotFound();
    $this->get(route('auth.google.callback'))->assertNotFound();
});

test('authenticated users are redirected away from google oauth routes', function () {
    enableGoogleDemoLogin();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('auth.google.redirect'))
        ->assertRedirect(route('dashboard'));

    $this->actingAs($user)
        ->get(route('auth.google.callback'))
        ->assertRedirect(route('dashboard'));
});

test('google redirect sends visitors to the provider', function () {
    enableGoogleDemoLogin();
    Socialite::fake('google');

    $this->get(route('auth.google.redirect'))
        ->assertRedirect('https://socialite.fake/google/authorize');
});

test('google callback creates a verified administrator in the demo workspace', function () {
    enableGoogleDemoLogin();
    $account = Account::factory()->create(['slug' => 'univoice']);
    Socialite::fake('google', SocialiteUser::fake([
        'name' => 'Demo Visitor',
        'email' => 'visitor@example.com',
    ]));

    $response = $this->get(route('auth.google.callback'));

    $response->assertRedirect(route('inbox'));
    $response->assertSessionHas('account_id', $account->getKey());

    $user = User::query()->where('email', 'visitor@example.com')->sole();

    expect($user->name)->toBe('Demo Visitor')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->isAdministratorOf($account))->toBeTrue();

    $this->assertAuthenticatedAs($user);
});

test('google callback reuses an existing user and preserves their password', function () {
    enableGoogleDemoLogin();
    $account = Account::factory()->create(['slug' => 'univoice']);
    $existing = User::factory()->unverified()->create([
        'name' => 'Existing User',
        'email' => 'existing@example.com',
        'password' => Hash::make('original-password'),
    ]);
    Socialite::fake('google', SocialiteUser::fake([
        'name' => 'Google Name',
        'email' => 'existing@example.com',
    ]));

    $this->get(route('auth.google.callback'))->assertRedirect(route('inbox'));

    $existing->refresh();

    expect(User::query()->where('email', 'existing@example.com')->count())->toBe(1)
        ->and($existing->name)->toBe('Existing User')
        ->and($existing->email_verified_at)->not->toBeNull()
        ->and(Hash::check('original-password', $existing->password))->toBeTrue()
        ->and($existing->isAdministratorOf($account))->toBeTrue();

    $this->assertAuthenticatedAs($existing);
});

test('google callback keeps an existing member role in the demo workspace', function () {
    enableGoogleDemoLogin();
    $account = Account::factory()->create(['slug' => 'univoice']);
    $agent = User::factory()->agentOf($account)->create(['email' => 'agent@example.com']);
    Socialite::fake('google', SocialiteUser::fake(['email' => 'agent@example.com']));

    $this->get(route('auth.google.callback'))->assertRedirect(route('inbox'));

    expect($agent->fresh()->isAdministratorOf($account))->toBeFalse();
    $this->assertAuthenticatedAs($agent);
});

test('google callback rejects a google account without an email', function () {
    enableGoogleDemoLogin();
    Account::factory()->create(['slug' => 'univoice']);
    Socialite::fake('google', SocialiteUser::fake(['email' => '']));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Google did not share an email address for your account.');

    $this->assertGuest();
});

test('google callback returns to login when the provider flow fails', function () {
    enableGoogleDemoLogin();
    Account::factory()->create(['slug' => 'univoice']);
    Socialite::fake('google', fn () => throw new InvalidStateException);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Google sign-in could not be completed. Please try again.');

    $this->assertGuest();
});

test('google callback returns to login when the demo workspace is missing', function () {
    enableGoogleDemoLogin();
    Socialite::fake('google', SocialiteUser::fake(['email' => 'visitor@example.com']));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'The demo workspace is not available yet.');

    $this->assertGuest();
    expect(User::query()->where('email', 'visitor@example.com')->exists())->toBeFalse();
});
