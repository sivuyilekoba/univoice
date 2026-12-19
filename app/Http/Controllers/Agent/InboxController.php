<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\InboxIndexRequest;
use App\Models\Account;
use App\Models\AccountUser;
use App\Models\Attachment;
use App\Models\CannedResponse;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Label;
use App\Models\Message;
use App\Models\Team;
use App\Models\User;
use App\Services\Ai\AiSettings;
use App\Services\Contacts\ContactPresenter;
use App\Services\Conversations\ConversationListQuery;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class InboxController extends Controller
{
    /**
     * How many of the most recent messages the thread pane renders.
     */
    protected const THREAD_MESSAGE_LIMIT = 100;

    public function __construct(
        private readonly ConversationListQuery $conversations,
        private readonly ContactPresenter $contactPresenter,
        private readonly AiSettings $aiSettings,
    ) {}

    /**
     * Show the agent desk with the conversation list and the open thread.
     */
    public function show(InboxIndexRequest $request): Response
    {
        $user = $request->user();
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        $filters = $request->filters();
        $conversation = $this->activeConversation($request);

        $paginator = $this->conversations
            ->paginate($user, $filters, $account)
            ->through(fn (Conversation $row): array => $this->present($row));

        return Inertia::render('agent/Inbox', [
            'filters' => $filters,
            'counts' => $this->conversations->counts($user, $filters, $account),
            'conversations' => $paginator,
            'activeId' => $conversation?->getKey(),
            'thread' => fn () => $conversation === null ? null : $this->presentThread($conversation),
            'activeContact' => fn () => $conversation === null
                ? null
                : $this->contactPresenter->detail($conversation->contact, $user, $account),
            'members' => fn () => $this->members($account),
            'teams' => fn () => $this->teams($account),
            'labels' => fn () => $this->labels($account),
            'cannedResponses' => fn () => $this->cannedResponses($account),
            'aiConfigured' => fn () => $this->aiSettings->isConfigured($account),
        ]);
    }

    /**
     * The conversation selected in the URL, scoped to what the user may see.
     */
    protected function activeConversation(InboxIndexRequest $request): ?Conversation
    {
        $conversation = $request->route('conversation');

        if (! is_numeric($conversation)) {
            return null;
        }

        $model = Conversation::query()
            ->with(['contact', 'inbox', 'assignee', 'team', 'labels'])
            ->find((int) $conversation);

        abort_if($model === null, 404);

        Gate::authorize('view', $model);

        return $model;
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
                'name' => $conversation->contact->name ?: null,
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
                ->map(fn (Label $label): array => $this->presentLabel($label))
                ->all(),
            'last_message' => $lastMessage === null ? null : [
                'content' => $lastMessage->content,
                'created_at' => $lastMessage->created_at?->toIso8601String(),
                'is_private' => $lastMessage->isPrivate(),
                'type' => $lastMessage->message_type->value,
            ],
        ];
    }

    /**
     * Shape the conversation shown in the thread pane.
     *
     * @return array<string, mixed>
     */
    protected function presentThread(Conversation $conversation): array
    {
        $messages = $conversation->messages()
            ->with(['sender', 'attachments'])
            ->orderByDesc('id')
            ->limit(self::THREAD_MESSAGE_LIMIT)
            ->get()
            ->reverse()
            ->values();

        return [
            'id' => $conversation->getKey(),
            'uuid' => $conversation->uuid,
            'display_id' => $conversation->display_id,
            'status' => $conversation->status->value,
            'priority' => $conversation->priority->value,
            'waiting_since' => $conversation->waiting_since?->toIso8601String(),
            'first_reply_created_at' => $conversation->first_reply_created_at?->toIso8601String(),
            'last_activity_at' => $conversation->last_activity_at?->toIso8601String(),
            'contact' => [
                'id' => $conversation->contact->getKey(),
                'name' => $conversation->contact->name ?: null,
                'email' => $conversation->contact->email,
                'phone_number' => $conversation->contact->phone_number,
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
            'team' => $conversation->team === null ? null : [
                'id' => $conversation->team->getKey(),
                'name' => $conversation->team->name,
            ],
            'labels' => $conversation->labels
                ->map(fn (Label $label): array => $this->presentLabel($label))
                ->all(),
            'messages' => $messages
                ->map(fn (Message $message): array => $this->presentMessage($message))
                ->all(),
        ];
    }

    /**
     * @return array{id: int, title: string, color: string}
     */
    protected function presentLabel(Label $label): array
    {
        return [
            'id' => $label->getKey(),
            'title' => $label->title,
            'color' => $label->color,
        ];
    }

    /**
     * Shape one message for the thread pane.
     *
     * @return array<string, mixed>
     */
    protected function presentMessage(Message $message): array
    {
        $sender = $message->sender;

        return [
            'id' => $message->getKey(),
            'message_type' => $message->message_type->value,
            'content_type' => $message->content_type->value,
            'private' => $message->isPrivate(),
            'content' => $message->content,
            'status' => $message->status?->value,
            'created_at' => $message->created_at?->toIso8601String(),
            'sender' => [
                'id' => $message->sender_id,
                'name' => $this->senderName($sender),
                'type' => match (true) {
                    $message->isFromUser() => 'user',
                    $message->isFromContact() => 'contact',
                    default => null,
                },
            ],
            'attachments' => $message->attachments
                ->map(fn (Attachment $attachment): array => [
                    'id' => $attachment->getKey(),
                    'file_type' => $attachment->file_type->value,
                    'url' => $attachment->file_path === null
                        ? $attachment->external_url
                        : Storage::disk('public')->url($attachment->file_path),
                    'name' => data_get($attachment->meta, 'name'),
                    'size' => data_get($attachment->meta, 'size'),
                ])
                ->all(),
        ];
    }

    protected function senderName(mixed $sender): ?string
    {
        return match (true) {
            $sender instanceof User => $sender->availableName(),
            $sender instanceof Contact => $sender->name,
            default => null,
        };
    }

    /**
     * Account members available as assignees.
     *
     * @return array<int, array{id: int, name: string, role: string, availability: string}>
     */
    protected function members(Account $account): array
    {
        return $account->accountUsers()
            ->with('user')
            ->get()
            ->sortBy(fn (AccountUser $member): string => $member->user->availableName())
            ->values()
            ->map(fn (AccountUser $member): array => [
                'id' => $member->user->getKey(),
                'name' => $member->user->availableName(),
                'role' => $member->role->value,
                'availability' => $member->user->availability->value,
            ])
            ->all();
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    protected function teams(Account $account): array
    {
        return $account->teams()
            ->orderBy('name')
            ->get()
            ->map(fn (Team $team): array => [
                'id' => $team->getKey(),
                'name' => $team->name,
            ])
            ->all();
    }

    /**
     * @return array<int, array{id: int, title: string, color: string}>
     */
    protected function labels(Account $account): array
    {
        return $account->labels()
            ->orderBy('title')
            ->get()
            ->map(fn (Label $label): array => $this->presentLabel($label))
            ->all();
    }

    /**
     * @return array<int, array{id: int, short_code: string, content: string}>
     */
    protected function cannedResponses(Account $account): array
    {
        return $account->cannedResponses()
            ->orderBy('short_code')
            ->get()
            ->map(fn (CannedResponse $response): array => [
                'id' => $response->getKey(),
                'short_code' => $response->short_code,
                'content' => $response->content,
            ])
            ->all();
    }
}
