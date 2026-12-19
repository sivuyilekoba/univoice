<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAiSettingsRequest;
use App\Models\Account;
use App\Services\Ai\AiAssistant;
use App\Services\Ai\AiException;
use App\Services\Ai\AiSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AiSettingsController extends Controller
{
    public function __construct(
        private readonly AiSettings $settings,
        private readonly AiAssistant $assistant,
    ) {}

    /**
     * Show the workspace AI configuration.
     */
    public function index(Request $request): Response
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        return Inertia::render('agent/settings/Ai', [
            'configured' => $this->settings->isConfigured($account),
            'keyHint' => $this->settings->hint($account),
            'model' => (string) config('services.openai.model'),
            'testResult' => $request->session()->get('aiTest'),
        ]);
    }

    /**
     * Store an encrypted AI provider API key and verify the provider is reachable.
     */
    public function update(UpdateAiSettingsRequest $request): RedirectResponse
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        $apiKey = (string) $request->validated('api_key');

        $this->settings->store($account, $apiKey);

        return back()->with('aiTest', $this->runConnectionTest($account, $apiKey));
    }

    /**
     * Test the saved workspace key without changing it.
     */
    public function test(Request $request): JsonResponse
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        $result = $this->runConnectionTest($account);

        if (! $result['ok']) {
            return response()->json([
                'message' => $result['message'],
                'errors' => ['ai' => [$result['message']]],
            ], 422);
        }

        return response()->json($result);
    }

    /**
     * Remove the workspace AI provider API key.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        $this->settings->forget($account);

        return back();
    }

    /**
     * @return array{ok: bool, message: string}
     */
    protected function runConnectionTest(Account $account, ?string $apiKey = null): array
    {
        $startedAt = microtime(true);

        try {
            $this->assistant->testConnection($account, $apiKey);
        } catch (AiException $exception) {
            return ['ok' => false, 'message' => $exception->getMessage()];
        }

        $model = (string) config('services.openai.model');
        $milliseconds = (int) round((microtime(true) - $startedAt) * 1000);

        return [
            'ok' => true,
            'message' => sprintf('Connected to %s in %d ms.', $model, $milliseconds),
        ];
    }
}
