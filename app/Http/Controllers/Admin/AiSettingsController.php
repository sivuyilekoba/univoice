<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAiSettingsRequest;
use App\Models\Account;
use App\Services\Ai\AiSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AiSettingsController extends Controller
{
    public function __construct(
        private readonly AiSettings $settings,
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
        ]);
    }

    /**
     * Store an encrypted AI provider API key for the workspace.
     */
    public function update(UpdateAiSettingsRequest $request): RedirectResponse
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        $this->settings->store($account, (string) $request->validated('api_key'));

        return back();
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
}
