<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCannedResponseRequest;
use App\Http\Requests\Admin\UpdateCannedResponseRequest;
use App\Models\Account;
use App\Models\CannedResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CannedResponseController extends Controller
{
    /**
     * List the account canned responses by short code.
     */
    public function index(Request $request): Response
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        $cannedResponses = $account->cannedResponses()
            ->orderBy('short_code')
            ->get()
            ->map(fn (CannedResponse $cannedResponse): array => $this->present($cannedResponse))
            ->all();

        return Inertia::render('agent/settings/CannedResponses', [
            'cannedResponses' => $cannedResponses,
        ]);
    }

    public function store(StoreCannedResponseRequest $request): RedirectResponse
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        $validated = $request->validated();

        $account->cannedResponses()->create([
            'short_code' => $validated['short_code'],
            'content' => $validated['content'],
        ]);

        return back();
    }

    public function update(UpdateCannedResponseRequest $request, CannedResponse $cannedResponse): RedirectResponse
    {
        $cannedResponse->fill(array_intersect_key($request->validated(), array_flip([
            'short_code',
            'content',
        ])))->save();

        return back();
    }

    public function destroy(CannedResponse $cannedResponse): RedirectResponse
    {
        $cannedResponse->delete();

        return back();
    }

    /**
     * @return array{id: int, short_code: string, content: string}
     */
    protected function present(CannedResponse $cannedResponse): array
    {
        return [
            'id' => $cannedResponse->getKey(),
            'short_code' => $cannedResponse->short_code,
            'content' => $cannedResponse->content,
        ];
    }
}
