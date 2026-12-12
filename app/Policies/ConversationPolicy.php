<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        if ($user->accountUserFor($conversation->account_id) === null) {
            return false;
        }

        if ($user->isAdministratorOf($conversation->account_id)) {
            return true;
        }

        if ($user->belongsToInbox($conversation->inbox_id)) {
            return true;
        }

        return $conversation->team_id !== null
            && $user->teams()->whereKey($conversation->team_id)->exists();
    }

    public function update(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }

    public function delete(User $user, Conversation $conversation): bool
    {
        return $user->isAdministratorOf($conversation->account_id);
    }
}
