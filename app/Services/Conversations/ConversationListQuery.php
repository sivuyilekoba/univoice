<?php

namespace App\Services\Conversations;

use App\Enums\ConversationStatus;
use App\Models\Account;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Builds the filtered, visibility-scoped conversation list for the desk.
 *
 * Filters are already validated by the caller:
 * - scope: all | me | unassigned
 * - status: all | open | pending | resolved | snoozed
 * - sort: latest | oldest
 */
class ConversationListQuery
{
    public const PER_PAGE = 25;

    /**
     * @param  array{scope: string, status: string, sort: string}  $filters
     * @return LengthAwarePaginator<int, Conversation>
     */
    public function paginate(User $user, array $filters, ?Account $account = null): LengthAwarePaginator
    {
        return $this->base($user, $filters, $account)
            ->with(['contact', 'inbox', 'assignee', 'labels', 'lastMessage'])
            ->withUnreadCountFor($user)
            ->when(
                $filters['sort'] === 'oldest',
                fn (Builder $query): Builder => $query
                    ->orderBy('conversations.last_activity_at')
                    ->orderBy('conversations.id'),
                fn (Builder $query): Builder => $query
                    ->orderByDesc('conversations.last_activity_at')
                    ->orderByDesc('conversations.id'),
            )
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /**
     * Counts for the filter tabs.
     *
     * Scope counts ignore the active scope so each tab keeps a stable total
     * while the status filter is applied; status counts ignore the status
     * filter so every tab shows its own total.
     *
     * @param  array{scope: string, status: string, sort: string}  $filters
     * @return array{all: int, me: int, unassigned: int, statuses: array<string, int>}
     */
    public function counts(User $user, array $filters, ?Account $account = null): array
    {
        $scoped = Conversation::query()
            ->visibleTo($user, $account)
            ->when(
                $filters['status'] !== 'all',
                fn (Builder $query): Builder => $query->where('conversations.status', $filters['status']),
            )
            ->reorder()
            ->selectRaw('count(*) as total')
            ->selectRaw('sum(case when conversations.assignee_id = ? then 1 else 0 end) as mine', [$user->getKey()])
            ->selectRaw('sum(case when conversations.assignee_id is null then 1 else 0 end) as unassigned')
            ->first();

        $statuses = Conversation::query()
            ->visibleTo($user, $account)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [];

        foreach (ConversationStatus::cases() as $status) {
            $statusCounts[$status->value] = (int) ($statuses[$status->value] ?? 0);
        }

        return [
            'all' => (int) ($scoped?->getAttribute('total') ?? 0),
            'me' => (int) ($scoped?->getAttribute('mine') ?? 0),
            'unassigned' => (int) ($scoped?->getAttribute('unassigned') ?? 0),
            'statuses' => $statusCounts,
        ];
    }

    /**
     * @param  array{scope: string, status: string, sort: string}  $filters
     * @return Builder<Conversation>
     */
    protected function base(User $user, array $filters, ?Account $account = null): Builder
    {
        return Conversation::query()
            ->visibleTo($user, $account)
            ->when(
                $filters['status'] !== 'all',
                fn (Builder $query): Builder => $query->where('conversations.status', $filters['status']),
            )
            ->when(
                $filters['scope'] === 'me',
                fn (Builder $query): Builder => $query->where('conversations.assignee_id', $user->getKey()),
            )
            ->when(
                $filters['scope'] === 'unassigned',
                fn (Builder $query): Builder => $query->whereNull('conversations.assignee_id'),
            );
    }
}
