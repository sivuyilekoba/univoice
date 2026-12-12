<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\UpdateConversationLabelsRequest;
use App\Models\Conversation;
use App\Services\Conversations\ConversationLabelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ConversationLabelController extends Controller
{
    public function __construct(
        private readonly ConversationLabelService $labels,
    ) {}

    /**
     * Replace the conversation labels with the submitted set.
     */
    public function update(
        UpdateConversationLabelsRequest $request,
        Conversation $conversation,
    ): RedirectResponse {
        Gate::authorize('update', $conversation);

        /** @var array<int, int> $labelIds */
        $labelIds = array_map(
            static fn (mixed $id): int => (int) $id,
            (array) $request->validated('labels'),
        );

        $this->labels->sync($conversation, array_values(array_unique($labelIds)));

        return back();
    }
}
