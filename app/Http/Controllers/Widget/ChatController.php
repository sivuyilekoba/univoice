<?php

namespace App\Http\Controllers\Widget;

use App\Http\Controllers\Controller;
use App\Services\Widget\WidgetMessagePresenter;
use App\Services\Widget\WidgetSession;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChatController extends Controller
{
    public function __construct(
        protected WidgetSession $sessions,
        protected WidgetMessagePresenter $messages,
    ) {}

    /**
     * Render the public chat, standalone or inside the embed iframe.
     */
    public function show(Request $request, string $token): Response
    {
        $inbox = $this->sessions->inbox($token);
        $channel = $inbox->webWidget();

        abort_if($channel === null, 404);

        $contactInbox = $this->sessions->current($request, $inbox);
        $conversation = $contactInbox === null
            ? null
            : $this->sessions->conversation($contactInbox);

        return Inertia::render('widget/Chat', [
            'token' => $token,
            'embedded' => $request->routeIs('widget.embed'),
            'channel' => [
                'name' => $inbox->name,
                'title' => $channel->welcome_title ?? 'Hi there!',
                'tagline' => $channel->welcome_tagline,
                'color' => $channel->widget_color,
                'reply_time' => $channel->reply_time,
                'pre_chat_form_enabled' => $channel->pre_chat_form_enabled,
                'require_email' => (bool) data_get($channel->pre_chat_form_options, 'require_email', false),
            ],
            'visitor' => $contactInbox === null ? null : [
                'name' => $contactInbox->contact?->name,
                'email' => $contactInbox->contact?->email,
            ],
            'messages' => $conversation === null
                ? []
                : $this->messages->collection($conversation),
        ]);
    }
}
