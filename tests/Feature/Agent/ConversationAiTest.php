<?php

use App\Models\Account;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Inbox;
use App\Models\User;
use App\Services\Ai\AiSettings;
use App\Services\Ai\OpenAiClientFactory;
use App\Services\Messages\MessageBuilder;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use OpenAI\Contracts\ClientContract;
use OpenAI\Exceptions\ErrorException;
use OpenAI\Exceptions\RateLimitException;
use OpenAI\Exceptions\ServerException;
use OpenAI\Responses\Chat\CreateResponse;
use OpenAI\Testing\ClientFake;
use Psr\Http\Client\ClientInterface;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->account = Account::factory()->create();
    $this->inbox = Inbox::factory()->create(['account_id' => $this->account->getKey()]);
    $this->agent = User::factory()->agentOf($this->account)->create();
    $this->inbox->members()->attach($this->agent->getKey());
    $this->contact = Contact::factory()->create([
        'account_id' => $this->account->getKey(),
        'name' => 'Ada Lovelace',
    ]);
    $this->conversation = Conversation::factory()
        ->forInbox($this->inbox)
        ->forContact($this->contact)
        ->create();

    app(AiSettings::class)->store($this->account, 'sk-or-v1-live-test-key-1234');
});

function aiChatResponse(string $content): CreateResponse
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

function useFakeAi(ClientFake $fake): void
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

it('summarizes the public conversation through the configured provider and model', function (): void {
    $messages = app(MessageBuilder::class);
    $messages->incoming($this->conversation, $this->contact, 'My order arrived damaged.');
    $messages->outgoing($this->conversation->fresh(), $this->agent, 'Internal: customer is a VIP', private: true);
    $messages->activity($this->conversation->fresh(), 'Conversation assigned to agent.');

    $fake = new ClientFake([
        aiChatResponse('Customer reports a damaged order and needs a replacement.'),
    ]);
    useFakeAi($fake);

    $this->actingAs($this->agent)
        ->postJson(route('conversations.ai.summary', $this->conversation))
        ->assertOk()
        ->assertJson([
            'summary' => 'Customer reports a damaged order and needs a replacement.',
        ]);

    $fake->chat()->assertSent(function (string $method, array $parameters): bool {
        $contents = collect($parameters['messages'] ?? [])
            ->map(fn (array $message): string => (string) $message['content'])
            ->implode("\n");

        expect($method)->toBe('create')
            ->and($parameters['model'])->toBe('openrouter/free')
            ->and($contents)->toContain('My order arrived damaged.')
            ->and($contents)->not->toContain('Internal: customer is a VIP')
            ->and($contents)->not->toContain('Conversation assigned to agent.');

        return true;
    });
});

it('drafts a reply with the instruction, tone, and existing draft without sending it', function (): void {
    $messages = app(MessageBuilder::class);
    $messages->incoming($this->conversation, $this->contact, 'Where is my refund?');
    $messages->outgoing($this->conversation->fresh(), $this->agent, 'Internal: check billing', private: true);

    $countBefore = $this->conversation->messages()->count();

    $fake = new ClientFake([
        aiChatResponse('Hi Ada, thanks for reaching out. Refunds take 3–5 business days.'),
    ]);
    useFakeAi($fake);

    $this->actingAs($this->agent)
        ->postJson(route('conversations.ai.reply', $this->conversation), [
            'instruction' => 'Mention the 3-5 day refund window.',
            'tone' => 'professional',
            'draft' => 'We are looking into it.',
        ])
        ->assertOk()
        ->assertJson([
            'draft' => 'Hi Ada, thanks for reaching out. Refunds take 3–5 business days.',
        ]);

    $fake->chat()->assertSent(function (string $method, array $parameters): bool {
        $contents = collect($parameters['messages'] ?? [])
            ->map(fn (array $message): string => (string) $message['content'])
            ->implode("\n");

        expect($contents)->toContain('Where is my refund?')
            ->and($contents)->toContain('professional tone')
            ->and($contents)->toContain('Mention the 3-5 day refund window.')
            ->and($contents)->toContain('We are looking into it.')
            ->and($contents)->not->toContain('Internal: check billing');

        return true;
    });

    expect($this->conversation->messages()->count())->toBe($countBefore);
});

it('rejects invalid draft input before calling the provider', function (): void {
    $fake = new ClientFake;
    useFakeAi($fake);

    $this->actingAs($this->agent)
        ->postJson(route('conversations.ai.reply', $this->conversation), [
            'instruction' => str_repeat('a', 501),
            'tone' => 'sarcastic',
            'draft' => str_repeat('b', 10001),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['instruction', 'tone', 'draft']);

    $fake->assertNothingSent();
});

it('refuses to summarize when only private notes or activity exist', function (): void {
    $messages = app(MessageBuilder::class);
    $messages->outgoing($this->conversation, $this->agent, 'Internal only', private: true);
    $messages->activity($this->conversation->fresh(), 'Status changed.');

    $fake = new ClientFake;
    useFakeAi($fake);

    $this->actingAs($this->agent)
        ->postJson(route('conversations.ai.summary', $this->conversation))
        ->assertUnprocessable()
        ->assertJsonPath('errors.ai.0', 'There are no customer-visible messages to summarize yet.');

    $this->actingAs($this->agent)
        ->postJson(route('conversations.ai.reply', $this->conversation), [])
        ->assertUnprocessable()
        ->assertJsonPath('errors.ai.0', 'There are no customer-visible messages to reply to yet.');

    $fake->assertNothingSent();
});

it('requires AI to be configured for the workspace', function (): void {
    app(MessageBuilder::class)->incoming($this->conversation, $this->contact, 'Hello?');
    app(AiSettings::class)->forget($this->account);

    $fake = new ClientFake;
    useFakeAi($fake);

    $this->actingAs($this->agent)
        ->postJson(route('conversations.ai.summary', $this->conversation))
        ->assertUnprocessable()
        ->assertJsonPath(
            'errors.ai.0',
            'AI is not configured for this workspace. Ask an administrator to add an API key in Settings → AI.',
        );

    $fake->assertNothingSent();
});

it('maps provider authentication failures to a safe message', function (): void {
    app(MessageBuilder::class)->incoming($this->conversation, $this->contact, 'Hello?');

    $fake = new ClientFake([
        new ErrorException(
            ['message' => 'Invalid API key sk-or-v1-live-test-key-1234', 'type' => 'invalid_request_error'],
            new Response(401),
        ),
    ]);
    useFakeAi($fake);

    $response = $this->actingAs($this->agent)
        ->postJson(route('conversations.ai.summary', $this->conversation))
        ->assertUnprocessable()
        ->assertJsonPath(
            'errors.ai.0',
            'The AI provider rejected the workspace API key. Check the key in Settings → AI.',
        );

    expect($response->getContent())
        ->not->toContain('sk-or-v1-live-test-key-1234')
        ->not->toContain('Invalid API key');
});

it('maps provider rate limits to a safe message', function (): void {
    app(MessageBuilder::class)->incoming($this->conversation, $this->contact, 'Hello?');

    $fake = new ClientFake([
        new RateLimitException(new Response(429)),
    ]);
    useFakeAi($fake);

    $this->actingAs($this->agent)
        ->postJson(route('conversations.ai.summary', $this->conversation))
        ->assertUnprocessable()
        ->assertJsonPath(
            'errors.ai.0',
            'The AI provider is rate limiting requests. Wait a moment and try again.',
        );
});

it('returns a sanitized gateway error when the provider fails', function (): void {
    app(MessageBuilder::class)->incoming($this->conversation, $this->contact, 'Hello?');

    $fake = new ClientFake([
        new ServerException(new Response(500)),
    ]);
    useFakeAi($fake);

    $response = $this->actingAs($this->agent)
        ->postJson(route('conversations.ai.reply', $this->conversation), [])
        ->assertStatus(502)
        ->assertJsonStructure(['message']);

    expect($response->getContent())->not->toContain('Server error');
});

it('rejects empty provider responses', function (): void {
    app(MessageBuilder::class)->incoming($this->conversation, $this->contact, 'Hello?');

    $fake = new ClientFake([aiChatResponse('   ')]);
    useFakeAi($fake);

    $this->actingAs($this->agent)
        ->postJson(route('conversations.ai.summary', $this->conversation))
        ->assertStatus(502)
        ->assertJsonPath(
            'message',
            'The AI provider returned an empty response. Try again in a moment.',
        );
});

it('forbids agents outside the conversation inbox', function (): void {
    app(MessageBuilder::class)->incoming($this->conversation, $this->contact, 'Hello?');

    $outsider = User::factory()->agentOf($this->account)->create();
    $fake = new ClientFake;
    useFakeAi($fake);

    $this->actingAs($outsider)
        ->postJson(route('conversations.ai.summary', $this->conversation))
        ->assertForbidden();

    $this->actingAs($outsider)
        ->postJson(route('conversations.ai.reply', $this->conversation), [])
        ->assertForbidden();

    $fake->assertNothingSent();
});

it('does not leak conversations from another workspace', function (): void {
    $otherAccount = Account::factory()->create();
    $otherInbox = Inbox::factory()->create(['account_id' => $otherAccount->getKey()]);
    $otherContact = Contact::factory()->create(['account_id' => $otherAccount->getKey()]);
    $foreign = Conversation::factory()
        ->forInbox($otherInbox)
        ->forContact($otherContact)
        ->create();

    $fake = new ClientFake;
    useFakeAi($fake);

    $this->actingAs($this->agent)
        ->postJson(route('conversations.ai.summary', $foreign))
        ->assertNotFound();

    $this->actingAs($this->agent)
        ->postJson(route('conversations.ai.reply', $foreign), [])
        ->assertNotFound();

    $fake->assertNothingSent();
});

it('requires authentication for AI endpoints', function (): void {
    $this->postJson(route('conversations.ai.summary', $this->conversation))
        ->assertUnauthorized();

    $this->postJson(route('conversations.ai.reply', $this->conversation), [])
        ->assertUnauthorized();
});

it('throttles AI requests per agent', function (): void {
    app(MessageBuilder::class)->incoming($this->conversation, $this->contact, 'Hello?');

    $fake = new ClientFake(array_fill(0, 20, aiChatResponse('Summary.')));
    useFakeAi($fake);

    for ($attempt = 0; $attempt < 20; $attempt++) {
        $this->actingAs($this->agent)
            ->postJson(route('conversations.ai.summary', $this->conversation))
            ->assertOk();
    }

    $this->actingAs($this->agent)
        ->postJson(route('conversations.ai.summary', $this->conversation))
        ->assertTooManyRequests();
});

it('passes whether AI is configured to the desk page', function (): void {
    $this->actingAs($this->agent)
        ->get(route('inbox', ['conversation' => $this->conversation->getKey()]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('aiConfigured', true));

    app(AiSettings::class)->forget($this->account);

    $this->actingAs($this->agent)
        ->get(route('inbox', ['conversation' => $this->conversation->getKey()]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('aiConfigured', false));
});
