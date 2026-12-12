<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ConversationReadController extends Controller
{
    /**
     * Mark the conversation as read up to now for the current agent.
     */
    public function update(Request $request, Conversation $conversation): RedirectResponse
    {
        Gate::authorize('view', $conversation);

        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $conversation->markReadBy($user);

        return back();
    }
}
