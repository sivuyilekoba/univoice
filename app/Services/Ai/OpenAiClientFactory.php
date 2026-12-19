<?php

namespace App\Services\Ai;

use GuzzleHttp\Client as GuzzleClient;
use OpenAI\Contracts\ClientContract;
use OpenAI\Factory;
use Psr\Http\Client\ClientInterface;

/**
 * Builds an OpenAI-compatible client pointed at the configured provider
 * (OpenRouter by default, using its free model router).
 */
class OpenAiClientFactory
{
    public function make(string $apiKey, ?ClientInterface $httpClient = null): ClientContract
    {
        $timeout = max(1, (int) config('services.openai.timeout', 30));

        $client = $httpClient ?? new GuzzleClient([
            'timeout' => $timeout,
            'connect_timeout' => min($timeout, 10),
        ]);

        return (new Factory)
            ->withApiKey($apiKey)
            ->withBaseUri((string) config('services.openai.base_uri'))
            ->withHttpClient($client)
            ->withHttpHeader('HTTP-Referer', (string) config('app.url'))
            ->withHttpHeader('X-Title', (string) config('app.name'))
            ->make();
    }
}
