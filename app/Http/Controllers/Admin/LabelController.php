<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLabelRequest;
use App\Http\Requests\Admin\UpdateLabelRequest;
use App\Models\Account;
use App\Models\Label;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LabelController extends Controller
{
    /**
     * List the account labels.
     */
    public function index(Request $request): Response
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        $labels = $account->labels()
            ->withCount('conversations')
            ->orderBy('title')
            ->get()
            ->map(fn (Label $label): array => [
                'id' => $label->getKey(),
                'title' => $label->title,
                'color' => $label->color,
                'description' => $label->description,
                'conversations_count' => (int) $label->getAttribute('conversations_count'),
            ])
            ->all();

        return Inertia::render('agent/settings/Labels', [
            'labels' => $labels,
        ]);
    }

    public function store(StoreLabelRequest $request): RedirectResponse
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        $validated = $request->validated();

        $account->labels()->create([
            'title' => $validated['title'],
            'color' => $validated['color'],
            'description' => $validated['description'] ?? null,
        ]);

        return back();
    }

    public function update(UpdateLabelRequest $request, Label $label): RedirectResponse
    {
        $label->fill(array_intersect_key($request->validated(), array_flip([
            'title',
            'color',
            'description',
        ])))->save();

        return back();
    }

    public function destroy(Label $label): RedirectResponse
    {
        $label->conversations()->detach();
        $label->delete();

        return back();
    }
}
