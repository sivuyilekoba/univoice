<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\DraftAiReplyRequest;
use App\Models\Account;
use App\Models\Conversation;
use App\Services\Ai\AiAssistant;
use App\Services\Ai\AiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AiController extends Controller
{
    public function __construct(
        private readonly AiAssistant $assistant,
    ) {}

    /**
     * Summarize the public conversation for the agent.
     */
    public function summary(Request $request, Conversation $conversation): JsonResponse
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        Gate::authorize('view', $conversation);

        try {
            $summary = $this->assistant->summarize($account, $conversation);
        } catch (AiException $exception) {
            return $this->errorResponse($exception);
        }

        return response()->json(['summary' => $summary]);
    }

    /**
     * Draft a public reply for the agent to review and edit.
     */
    public function reply(DraftAiReplyRequest $request, Conversation $conversation): JsonResponse
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        Gate::authorize('update', $conversation);

        $validated = $request->validated();
        $tone = isset($validated['tone']) && is_string($validated['tone']) && $validated['tone'] !== ''
            ? $validated['tone']
            : 'friendly';

        try {
            $draft = $this->assistant->draftReply(
                $account,
                $conversation,
                isset($validated['instruction']) && is_string($validated['instruction'])
                    ? $validated['instruction']
                    : null,
                $tone,
                isset($validated['draft']) && is_string($validated['draft'])
                    ? $validated['draft']
                    : null,
            );
        } catch (AiException $exception) {
            return $this->errorResponse($exception);
        }

        return response()->json(['draft' => $draft]);
    }

    protected function errorResponse(AiException $exception): JsonResponse
    {
        if ($exception->status === 422) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => ['ai' => [$exception->getMessage()]],
            ], 422);
        }

        return response()->json([
            'message' => $exception->getMessage(),
        ], $exception->status);
    }
}
