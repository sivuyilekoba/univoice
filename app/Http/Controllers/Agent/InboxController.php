<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\InboxIndexRequest;
use App\Models\Account;
use App\Models\Conversation;
use App\Models\Label;
use App\Services\Conversations\ConversationListQuery;
use Inertia\Inertia;
use Inertia\Response;

class InboxController extends Controller
{
    public function __construct(
        private readonly ConversationListQuery $conversations,
    ) {}

    /**
     * Show the agent desk with the conversation list for the active filters.
     */
    public function show(InboxIndexRequest $request): Response
    {
        $user = $request->user();
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        $filters = $request->filters();

        $paginator = $this->conversations
            ->paginate($user, $filters, $account)
            ->through(fn (Conversation $conversation): array => $this->present($conversation));

        return Inertia::render('agent/Inbox', [
            'workspace' => [
                'name' => $account->name,
            ],
            'filters' => $filters,
            'counts' => $this->conversations->counts($user, $filters, $account),
            'conversations' => $paginator,
            'activeId' => $this->activeConversationId($request),
        ]);
    }

    /**
     * The conversation selected in the URL, used to highlight the list row.
     */
    protected function activeConversationId(InboxIndexRequest $request): ?int
    {
        $conversation = $request->route('conversation');

        return is_numeric($conversation) ? (int) $conversation : null;
    }

    /**
     * Shape one conversation for the list pane.
     *
     * @return array<string, mixed>
     */
    protected function present(Conversation $conversation): array
    {
        $lastMessage = $conversation->lastMessage;

        return [
            'id' => $conversation->getKey(),
            'uuid' => $conversation->uuid,
            'display_id' => $conversation->display_id,
            'status' => $conversation->status->value,
            'priority' => $conversation->priority->value,
            'unread_count' => (int) $conversation->getAttribute('unread_count'),
            'waiting_since' => $conversation->waiting_since?->toIso8601String(),
            'last_activity_at' => $conversation->last_activity_at?->toIso8601String(),
            'contact' => [
                'id' => $conversation->contact->getKey(),
                'name' => $conversation->contact->name,
                'email' => $conversation->contact->email,
                'blocked' => $conversation->contact->isBlocked(),
            ],
            'inbox' => [
                'id' => $conversation->inbox->getKey(),
                'name' => $conversation->inbox->name,
            ],
            'assignee' => $conversation->assignee === null ? null : [
                'id' => $conversation->assignee->getKey(),
                'name' => $conversation->assignee->availableName(),
            ],
            'labels' => $conversation->labels
                ->map(fn (Label $label): array => [
                    'id' => $label->getKey(),
                    'title' => $label->title,
                    'color' => $label->color,
                ])
                ->all(),
            'last_message' => $lastMessage === null ? null : [
                'content' => $lastMessage->content,
                'created_at' => $lastMessage->created_at?->toIso8601String(),
                'is_private' => $lastMessage->isPrivate(),
                'type' => $lastMessage->message_type->value,
            ],
        ];
    }
}
