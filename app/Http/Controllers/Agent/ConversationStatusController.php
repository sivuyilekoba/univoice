<?php

namespace App\Http\Controllers\Agent;

use App\Enums\ConversationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\UpdateConversationStatusRequest;
use App\Models\Conversation;
use App\Services\Conversations\ConversationStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ConversationStatusController extends Controller
{
    public function __construct(
        private readonly ConversationStatusService $statuses,
    ) {}

    public function update(
        UpdateConversationStatusRequest $request,
        Conversation $conversation,
    ): RedirectResponse {
        Gate::authorize('update', $conversation);

        $this->statuses->update(
            $conversation,
            ConversationStatus::from((string) $request->validated('status')),
        );

        return back();
    }
}
