<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInboxRequest;
use App\Http\Requests\Admin\UpdateInboxRequest;
use App\Models\Account;
use App\Models\Channel\WebWidget;
use App\Models\Inbox;
use App\Services\Accounts\AccountMembers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class InboxController extends Controller
{
    public function __construct(
        private readonly AccountMembers $members,
    ) {}

    /**
     * List the account inboxes with channel-specific settings.
     */
    public function index(Request $request): Response
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        $inboxes = $account->inboxes()
            ->with(['channel', 'members'])
            ->orderBy('name')
            ->get()
            ->map(fn (Inbox $inbox): array => $this->present($inbox))
            ->all();

        return Inertia::render('agent/settings/Inboxes', [
            'inboxes' => $inboxes,
            'members' => $this->members->list($account),
            'channelTypes' => [
                ['value' => 'web_widget', 'label' => 'Website widget'],
            ],
        ]);
    }

    /**
     * Create a website widget inbox for the account.
     */
    public function store(StoreInboxRequest $request): RedirectResponse
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        $validated = $request->validated();

        DB::transaction(function () use ($account, $validated): void {
            $channel = WebWidget::query()->create([
                'website_url' => null,
                'website_token' => (string) Str::uuid(),
                'widget_color' => '#2781F6',
                'welcome_title' => 'Hi there!',
                'welcome_tagline' => 'Ask us anything, we usually reply in a few minutes.',
                'reply_time' => 'in_a_few_minutes',
                'pre_chat_form_enabled' => false,
                'pre_chat_form_options' => [],
            ]);

            Inbox::query()->create([
                'account_id' => $account->getKey(),
                'name' => $validated['name'],
                'channel_type' => WebWidget::class,
                'channel_id' => $channel->getKey(),
                'enable_auto_assignment' => (bool) ($validated['enable_auto_assignment'] ?? true),
                'greeting_enabled' => false,
                'greeting_message' => null,
                'timezone' => 'UTC',
                'settings' => [],
            ]);
        });

        return redirect()->route('settings.inboxes.index');
    }

    /**
     * Update an inbox's shared settings and its channel-specific settings.
     */
    public function update(UpdateInboxRequest $request, Inbox $inbox): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($inbox, $request, $validated): void {
            $inbox->fill(array_intersect_key($validated, array_flip([
                'name',
                'enable_auto_assignment',
                'greeting_enabled',
                'greeting_message',
                'timezone',
            ])))->save();

            if (array_key_exists('member_ids', $validated)) {
                $inbox->members()->sync(array_map(
                    static fn (mixed $id): int => (int) $id,
                    (array) $validated['member_ids'],
                ));
            }

            $widget = $inbox->webWidget();

            if ($widget === null) {
                return;
            }

            $widget->fill(array_intersect_key($validated, array_flip([
                'website_url',
                'widget_color',
                'welcome_title',
                'welcome_tagline',
                'reply_time',
                'pre_chat_form_enabled',
            ])));

            $options = is_array($widget->pre_chat_form_options)
                ? $widget->pre_chat_form_options
                : [];

            if ($request->has('require_email')) {
                $options['require_email'] = $request->boolean('require_email');
            }

            $widget->pre_chat_form_options = $options;
            $widget->save();
        });

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    protected function present(Inbox $inbox): array
    {
        $widget = $inbox->webWidget();

        return [
            'id' => $inbox->getKey(),
            'name' => $inbox->name,
            'channel_type' => $widget?->type() ?? $inbox->channel_type,
            'channel_label' => $widget?->displayName() ?? 'Unknown channel',
            'is_web_widget' => $inbox->isWebWidget(),
            'enable_auto_assignment' => $inbox->enable_auto_assignment,
            'greeting_enabled' => $inbox->greeting_enabled,
            'greeting_message' => $inbox->greeting_message,
            'timezone' => $inbox->timezone,
            'member_ids' => $inbox->members
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all(),
            'web_widget' => $widget === null ? null : [
                'website_url' => $widget->website_url,
                'website_token' => $widget->website_token,
                'widget_color' => $widget->widget_color,
                'welcome_title' => $widget->welcome_title,
                'welcome_tagline' => $widget->welcome_tagline,
                'reply_time' => $widget->reply_time,
                'pre_chat_form_enabled' => $widget->pre_chat_form_enabled,
                'require_email' => (bool) data_get($widget->pre_chat_form_options, 'require_email', false),
                'embed_script' => sprintf(
                    '<script src="%s" data-token="%s" data-color="%s" defer></script>',
                    url('/widget.js'),
                    $widget->website_token,
                    $widget->widget_color,
                ),
            ],
        ];
    }
}
