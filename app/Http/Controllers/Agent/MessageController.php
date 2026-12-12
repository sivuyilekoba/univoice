<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\StoreMessageRequest;
use App\Models\Conversation;
use App\Models\User;
use App\Services\Messages\AttachmentStore;
use App\Services\Messages\MessageBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

class MessageController extends Controller
{
    public function __construct(
        private readonly MessageBuilder $messages,
        private readonly AttachmentStore $attachments,
    ) {}

    /**
     * Send a public reply or a private note on the conversation.
     */
    public function store(StoreMessageRequest $request, Conversation $conversation): RedirectResponse
    {
        Gate::authorize('update', $conversation);

        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $message = $this->messages->outgoing(
            $conversation,
            $user,
            $request->string('content')->toString(),
            $request->boolean('private'),
        );

        /** @var array<int, UploadedFile> $attachments */
        $attachments = array_values(array_filter(
            (array) $request->file('attachments', []),
            static fn (mixed $file): bool => $file instanceof UploadedFile,
        ));

        $this->attachments->store($message, $attachments);

        return back();
    }
}
