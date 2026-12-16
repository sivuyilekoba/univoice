<?php

namespace App\Services\Accounts;

use App\Models\Account;
use App\Models\AccountUser;

class AccountMembers
{
    /**
     * Account members shaped for admin pickers and lists.
     *
     * @return array<int, array{id: int, name: string, email: string, role: string, availability: string}>
     */
    public function list(Account $account): array
    {
        return $account->accountUsers()
            ->with('user')
            ->get()
            ->sortBy(fn (AccountUser $member): string => $member->user->availableName())
            ->values()
            ->map(fn (AccountUser $member): array => [
                'id' => $member->user->getKey(),
                'name' => $member->user->availableName(),
                'email' => $member->user->email,
                'role' => $member->role->value,
                'availability' => $member->user->availability->value,
            ])
            ->all();
    }
}
