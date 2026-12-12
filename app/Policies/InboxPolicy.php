<?php

namespace App\Policies;

use App\Models\Inbox;
use App\Models\User;

class InboxPolicy
{
    public function view(User $user, Inbox $inbox): bool
    {
        if ($user->accountUserFor($inbox->account_id) === null) {
            return false;
        }

        return $user->isAdministratorOf($inbox->account_id)
            || $user->belongsToInbox($inbox->getKey());
    }

    public function manage(User $user, Inbox $inbox): bool
    {
        return $user->isAdministratorOf($inbox->account_id);
    }

    public function update(User $user, Inbox $inbox): bool
    {
        return $this->manage($user, $inbox);
    }
}
