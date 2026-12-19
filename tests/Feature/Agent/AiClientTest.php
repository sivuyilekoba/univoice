<?php

use App\Services\Ai\OpenAiClientFactory;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

uses(RefreshDatabase::class);

it('sends chat completions to the OpenRouter free model endpoint', function (): void {
    $captured = null;

    $httpClient = new class($captured) implements ClientInterface
    {
        /** @var RequestInterface|null */
        public $request = null;

        /** @var RequestInterface|null */
        private $captured;

        public function __construct(&$captured)
        {
            $this->captured = &$captured;
        }

        public function sendRequest(RequestInterface $request): ResponseInterface
        {
            $this->request = $request;
            $this->captured = $request;

            return new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'id' => 'chatcmpl-test',
                'object' => 'chat.completion',
                'created' => 1_700_000_000,
                'model' => 'openrouter/free',
                'choices' => [
                    [
                        'index' => 0,
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'Drafted reply.',
                        ],
                        'finish_reason' => 'stop',
                    ],
                ],
            ], JSON_THROW_ON_ERROR));
        }
    };

    $client = app(OpenAiClientFactory::class)->make('sk-or-v1-test-key-9999', $httpClient);

    $response = $client->chat()->create([
        'model' => config('services.openai.model'),
        'messages' => [
            ['role' => 'user', 'content' => 'Hello'],
        ],
    ]);

    expect($response->choices[0]->message->content)->toBe('Drafted reply.')
        ->and($captured)->toBeInstanceOf(RequestInterface::class)
        ->and($captured->getMethod())->toBe('POST')
        ->and((string) $captured->getUri())->toBe('https://openrouter.ai/api/v1/chat/completions')
        ->and($captured->getHeaderLine('Authorization'))->toBe('Bearer sk-or-v1-test-key-9999');

    $payload = json_decode((string) $captured->getBody(), true, flags: JSON_THROW_ON_ERROR);

    expect($payload['model'])->toBe('openrouter/free')
        ->and(config('services.openai.base_uri'))->toBe('https://openrouter.ai/api/v1');
});
