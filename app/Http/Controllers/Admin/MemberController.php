<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMemberRequest;
use App\Http\Requests\Admin\UpdateMemberRequest;
use App\Models\Account;
use App\Models\User;
use App\Services\Accounts\AccountMembers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    public function __construct(
        private readonly AccountMembers $members,
    ) {}

    /**
     * List the workspace members.
     */
    public function index(Request $request): Response
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        return Inertia::render('agent/settings/Members', [
            'members' => $this->members->list($account),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    /**
     * Create an agent account and add it to the current workspace.
     */
    public function store(StoreMemberRequest $request): RedirectResponse
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        $validated = $request->validated();

        DB::transaction(function () use ($account, $validated): void {
            $user = new User;
            $user->forceFill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'email_verified_at' => now(),
            ])->save();

            $account->addMember($user, AccountRole::from((string) $validated['role']));
        });

        return back();
    }

    /**
     * Change a workspace member's role while keeping at least one administrator.
     */
    public function update(UpdateMemberRequest $request, User $user): RedirectResponse
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        $membership = $account->accountUsers()
            ->where('user_id', $user->getKey())
            ->firstOrFail();

        $role = AccountRole::from((string) $request->validated('role'));

        if ($membership->isAdministrator() && $role !== AccountRole::Administrator) {
            $administrators = $account->accountUsers()
                ->where('role', AccountRole::Administrator->value)
                ->count();

            if ($administrators <= 1) {
                throw ValidationException::withMessages([
                    'role' => 'A workspace needs at least one administrator.',
                ]);
            }
        }

        $membership->update(['role' => $role]);

        return back();
    }
}
