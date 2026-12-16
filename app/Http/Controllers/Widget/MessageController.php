<?php

namespace App\Http\Controllers\Widget;

use App\Http\Controllers\Controller;
use App\Http\Requests\Widget\StoreWidgetMessageRequest;
use App\Services\Messages\InboundMessageIngestor;
use App\Services\Widget\WidgetMessagePresenter;
use App\Services\Widget\WidgetSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function __construct(
        protected WidgetSession $sessions,
        protected WidgetMessagePresenter $messages,
        protected InboundMessageIngestor $ingestor,
    ) {}

    /**
     * Public messages for polling. Returns an empty list before a session starts.
     */
    public function index(Request $request, string $token): JsonResponse
    {
        $inbox = $this->sessions->inbox($token);
        $contactInbox = $this->sessions->current($request, $inbox);

        if ($contactInbox === null) {
            return response()->json(['messages' => []]);
        }

        abort_if($contactInbox->contact?->isBlocked(), 403, 'This contact is blocked.');

        $conversation = $this->sessions->conversation($contactInbox);

        return response()->json([
            'conversation_id' => $conversation->getKey(),
            'messages' => $this->messages->collection($conversation),
        ]);
    }

    /**
     * Accept a message from the visitor.
     */
    public function store(StoreWidgetMessageRequest $request, string $token): JsonResponse
    {
        $inbox = $this->sessions->inbox($token);
        $contactInbox = $this->sessions->current($request, $inbox);

        abort_if($contactInbox === null, 403, 'Start a conversation before sending a message.');

        $contact = $contactInbox->contact;

        abort_if($contact === null, 403);
        abort_if($contact->isBlocked(), 403, 'This contact is blocked.');

        $conversation = $this->sessions->conversation($contactInbox);

        $message = $this->ingestor->ingest(
            $conversation,
            $contact,
            $request->string('content')->trim()->toString(),
        );

        return response()->json([
            'conversation_id' => $conversation->getKey(),
            'message' => $this->messages->one($message),
        ], 201);
    }
}
