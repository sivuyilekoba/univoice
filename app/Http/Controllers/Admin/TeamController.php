<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTeamRequest;
use App\Http\Requests\Admin\UpdateTeamRequest;
use App\Models\Account;
use App\Models\Conversation;
use App\Models\Team;
use App\Services\Accounts\AccountMembers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function __construct(
        private readonly AccountMembers $members,
    ) {}

    /**
     * List the account teams and members.
     */
    public function index(Request $request): Response
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        $teams = $account->teams()
            ->with('members')
            ->orderBy('name')
            ->get()
            ->map(fn (Team $team): array => $this->present($team))
            ->all();

        return Inertia::render('agent/settings/Teams', [
            'teams' => $teams,
            'members' => $this->members->list($account),
        ]);
    }

    public function store(StoreTeamRequest $request): RedirectResponse
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        $validated = $request->validated();

        DB::transaction(function () use ($account, $validated): void {
            $team = $account->teams()->create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'allow_auto_assign' => (bool) ($validated['allow_auto_assign'] ?? true),
            ]);

            if (array_key_exists('member_ids', $validated)) {
                $team->members()->sync(array_map(
                    static fn (mixed $id): int => (int) $id,
                    (array) $validated['member_ids'],
                ));
            }
        });

        return back();
    }

    public function update(UpdateTeamRequest $request, Team $team): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($team, $validated): void {
            $team->fill(array_intersect_key($validated, array_flip([
                'name',
                'description',
                'allow_auto_assign',
            ])))->save();

            if (array_key_exists('member_ids', $validated)) {
                $team->members()->sync(array_map(
                    static fn (mixed $id): int => (int) $id,
                    (array) $validated['member_ids'],
                ));
            }
        });

        return back();
    }

    public function destroy(Team $team): RedirectResponse
    {
        DB::transaction(function () use ($team): void {
            Conversation::query()
                ->where('team_id', $team->getKey())
                ->update(['team_id' => null]);

            $team->members()->detach();
            $team->delete();
        });

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    protected function present(Team $team): array
    {
        return [
            'id' => $team->getKey(),
            'name' => $team->name,
            'description' => $team->description,
            'allow_auto_assign' => $team->allow_auto_assign,
            'member_ids' => $team->members
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all(),
        ];
    }
}
