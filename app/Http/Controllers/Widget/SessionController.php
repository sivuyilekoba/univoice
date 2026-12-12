<?php

namespace App\Http\Controllers\Widget;

use App\Http\Controllers\Controller;
use App\Http\Requests\Widget\StartWidgetSessionRequest;
use App\Services\Messages\InboundMessageIngestor;
use App\Services\Widget\WidgetSession;
use Illuminate\Http\RedirectResponse;

class SessionController extends Controller
{
    public function __construct(
        protected WidgetSession $sessions,
        protected InboundMessageIngestor $messages,
    ) {}

    /**
     * Resolve the visitor from the pre-chat form and open their conversation.
     */
    public function store(StartWidgetSessionRequest $request, string $token): RedirectResponse
    {
        $inbox = $this->sessions->inbox($token);

        $name = $request->string('name')->trim()->toString();
        $email = $request->string('email')->trim()->lower()->toString();

        $contactInbox = $this->sessions->start($request, $inbox, [
            'name' => $name === '' ? null : $name,
            'email' => $email === '' ? null : $email,
        ]);

        $conversation = $this->sessions->conversation($contactInbox);

        $contact = $contactInbox->contact;

        abort_if($contact === null, 404);

        $content = $request->string('message')->trim()->toString();

        if ($content !== '') {
            $this->messages->ingest($conversation, $contact, $content);
        }

        return redirect()->route('widget.chat', ['token' => $token]);
    }
}
