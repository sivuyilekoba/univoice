<?php

use App\Models\Account;
use App\Models\User;
use App\Services\Ai\AiSettings;
use App\Services\Ai\OpenAiClientFactory;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Inertia\Testing\AssertableInertia as Assert;
use OpenAI\Contracts\ClientContract;
use OpenAI\Exceptions\ErrorException;
use OpenAI\Exceptions\TransporterException;
use OpenAI\Responses\Chat\CreateResponse;
use OpenAI\Testing\ClientFake;
use Psr\Http\Client\ClientInterface;

uses(RefreshDatabase::class);

function aiSettingsChatResponse(string $content): CreateResponse
{
    return CreateResponse::fake([
        'choices' => [
            [
                'index' => 0,
                'message' => [
                    'role' => 'assistant',
                    'content' => $content,
                ],
                'finish_reason' => 'stop',
            ],
        ],
    ]);
}

function useAiSettingsFake(ClientFake $fake): void
{
    app()->instance(OpenAiClientFactory::class, new class($fake) extends OpenAiClientFactory
    {
        public function __construct(private readonly ClientFake $fake) {}

        public function make(string $apiKey, ?ClientInterface $httpClient = null): ClientContract
        {
            return $this->fake;
        }
    });
}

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

    $fake = new ClientFake([aiSettingsChatResponse('OK')]);
    useAiSettingsFake($fake);

    $this->actingAs($this->admin)
        ->patch(route('settings.ai.update'), ['api_key' => "  {$key}  "])
        ->assertRedirect();

    $fake->chat()->assertSent(1);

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

it('runs a connection test after saving a key and flashes the success result', function (): void {
    $fake = new ClientFake([aiSettingsChatResponse('OK')]);
    useAiSettingsFake($fake);

    $this->actingAs($this->admin)
        ->patch(route('settings.ai.update'), ['api_key' => 'sk-or-v1-test-secret-key-9876'])
        ->assertRedirect()
        ->assertSessionHas('aiTest', fn (array $result): bool => $result['ok'] === true
            && str_contains($result['message'], 'Connected to openrouter/free'));

    expect(app(AiSettings::class)->isConfigured($this->account->fresh()))->toBeTrue();

    $this->actingAs($this->admin)
        ->get(route('settings.ai.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agent/settings/Ai')
            ->where('testResult.ok', true));
});

it('keeps the saved key and flashes a safe error when the connection test fails', function (): void {
    $fake = new ClientFake([
        new ErrorException(
            ['message' => 'Invalid API key sk-or-v1-test-secret-key-9876', 'type' => 'invalid_request_error'],
            new Response(401),
        ),
    ]);
    useAiSettingsFake($fake);

    $response = $this->actingAs($this->admin)
        ->patch(route('settings.ai.update'), ['api_key' => 'sk-or-v1-test-secret-key-9876'])
        ->assertRedirect()
        ->assertSessionHas('aiTest', fn (array $result): bool => $result['ok'] === false
            && str_contains($result['message'], 'rejected the workspace API key'));

    expect(app(AiSettings::class)->isConfigured($this->account->fresh()))->toBeTrue();
});

it('tests the stored key through the dedicated connection test endpoint', function (): void {
    app(AiSettings::class)->store($this->account, 'sk-or-v1-test-secret-key-9876');

    $fake = new ClientFake([aiSettingsChatResponse('OK')]);
    useAiSettingsFake($fake);

    $response = $this->actingAs($this->admin)
        ->postJson(route('settings.ai.test'))
        ->assertOk()
        ->assertJsonPath('ok', true);

    expect($response->json('message'))->toContain('Connected to openrouter/free');

    $fake->chat()->assertSent(function (string $method, array $parameters): bool {
        expect($parameters['model'])->toBe('openrouter/free')
            ->and($parameters['max_tokens'])->toBe(64);

        return true;
    });
});

it('returns a sanitized error from the connection test endpoint', function (): void {
    app(AiSettings::class)->store($this->account, 'sk-or-v1-test-secret-key-9876');

    $fake = new ClientFake([
        new TransporterException(
            new ConnectException(
                'cURL error 60: SSL certificate problem',
                new Request('POST', 'https://openrouter.ai/api/v1/chat/completions'),
            ),
        ),
    ]);
    useAiSettingsFake($fake);

    $response = $this->actingAs($this->admin)
        ->postJson(route('settings.ai.test'))
        ->assertUnprocessable()
        ->assertJsonPath('errors.ai.0', 'The AI provider could not be reached. Try again in a moment.');

    expect($response->getContent())->not->toContain('cURL error 60');
});

it('fails the connection test endpoint when no key is saved', function (): void {
    $fake = new ClientFake;
    useAiSettingsFake($fake);

    $this->actingAs($this->admin)
        ->postJson(route('settings.ai.test'))
        ->assertUnprocessable()
        ->assertJsonPath('errors.ai.0', 'Add an API key before testing the connection.');

    $fake->assertNothingSent();
});

it('forbids agents from testing the AI connection', function (): void {
    $this->actingAs($this->agent)
        ->postJson(route('settings.ai.test'))
        ->assertForbidden();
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
