<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\UpdateConversationAssignmentRequest;
use App\Models\Conversation;
use App\Models\Team;
use App\Models\User;
use App\Services\Conversations\ConversationAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ConversationAssignmentController extends Controller
{
    public function __construct(
        private readonly ConversationAssignmentService $assignments,
    ) {}

    /**
     * Assign the conversation to an agent, a team, or neither.
     */
    public function update(
        UpdateConversationAssignmentRequest $request,
        Conversation $conversation,
    ): RedirectResponse {
        Gate::authorize('update', $conversation);

        $validated = $request->validated();

        if (array_key_exists('assignee_id', $validated)) {
            $assigneeId = $validated['assignee_id'];

            $this->assignments->assignAgent(
                $conversation,
                is_numeric($assigneeId) ? User::query()->findOrFail((int) $assigneeId) : null,
            );
        }

        if (array_key_exists('team_id', $validated)) {
            $teamId = $validated['team_id'];

            $this->assignments->assignTeam(
                $conversation,
                is_numeric($teamId) ? Team::query()->findOrFail((int) $teamId) : null,
            );
        }

        return back();
    }
}
