<?php

namespace Database\Seeders;

use App\Enums\AccountRole;
use App\Enums\Availability;
use App\Enums\ConversationPriority;
use App\Enums\ConversationStatus;
use App\Models\Account;
use App\Models\CannedResponse;
use App\Models\Channel\WebWidget;
use App\Models\Contact;
use App\Models\ContactInbox;
use App\Models\Inbox;
use App\Models\Label;
use App\Models\Note;
use App\Models\Team;
use App\Models\User;
use App\Services\Conversations\ConversationBuilder;
use App\Services\Messages\MessageBuilder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Idempotent so the EthioDeploy start command can run db:seed on every
        // deploy without duplicating the demo workspace.
        if (Account::query()->where('slug', 'univoice')->exists()) {
            return;
        }

        DB::transaction(function (): void {
            $this->seedDemoWorkspace();
        });
    }

    private function seedDemoWorkspace(): void
    {
        $now = Carbon::now();

        $account = Account::query()->create([
            'name' => 'Univoice',
            'slug' => 'univoice',
            'support_email' => 'support@univoice.test',
            'settings' => [],
        ]);

        // Built directly instead of with factories so seeding also works in
        // production where composer install --no-dev omits Faker.
        $admin = new User([
            'name' => 'Amina Yusuf',
            'display_name' => 'Amina Y.',
            'email' => 'admin@univoice.test',
            'password' => 'Univoice@2026',
            'availability' => Availability::Online,
        ]);
        $admin->email_verified_at = $now;
        $admin->save();
        $account->addMember($admin, AccountRole::Administrator);

        $agent = new User([
            'name' => 'Daniel Mwangi',
            'display_name' => 'Daniel M.',
            'email' => 'agent@univoice.test',
            'password' => 'Univoice@2026',
            'availability' => Availability::Online,
        ]);
        $agent->email_verified_at = $now;
        $agent->save();
        $account->addMember($agent, AccountRole::Agent);

        $widget = WebWidget::query()->create([
            'website_url' => 'https://univoice.test',
            'website_token' => (string) Str::uuid(),
            'widget_color' => '#2867E4',
            'welcome_title' => 'Hi there 👋',
            'welcome_tagline' => 'Ask us anything about billing, your account or getting started.',
            'reply_time' => 'in_a_few_minutes',
            'pre_chat_form_enabled' => true,
            'pre_chat_form_options' => ['require_email' => true],
        ]);

        $inbox = Inbox::query()->create([
            'account_id' => $account->getKey(),
            'name' => 'Website',
            'channel_type' => WebWidget::class,
            'channel_id' => $widget->getKey(),
            'enable_auto_assignment' => true,
            'greeting_enabled' => false,
            'greeting_message' => null,
            'timezone' => 'UTC',
            'settings' => [],
        ]);

        $inbox->members()->attach([$admin->getKey(), $agent->getKey()]);

        $team = Team::query()->create([
            'account_id' => $account->getKey(),
            'name' => 'Support',
            'description' => 'Front-line support for website chat conversations.',
            'allow_auto_assign' => true,
        ]);

        $team->members()->attach([$admin->getKey(), $agent->getKey()]);

        $labels = collect([
            ['title' => 'billing', 'color' => '#e54666', 'description' => 'Invoices, refunds and plan changes'],
            ['title' => 'bug', 'color' => '#f76b15', 'description' => 'Broken behaviour in the product or widget'],
            ['title' => 'feature-request', 'color' => '#3e63dd', 'description' => 'Ideas and roadmap requests'],
            ['title' => 'onboarding', 'color' => '#0d9488', 'description' => 'Setup and getting-started help'],
            ['title' => 'refund', 'color' => '#d97706', 'description' => 'Refund and billing adjustment follow-ups'],
        ])->mapWithKeys(fn (array $label): array => [
            $label['title'] => Label::query()->create([
                'account_id' => $account->getKey(),
                ...$label,
            ]),
        ])->all();

        CannedResponse::query()->create([
            'account_id' => $account->getKey(),
            'short_code' => 'greeting',
            'content' => 'Hi! Thanks for reaching out — how can we help today?',
        ]);

        CannedResponse::query()->create([
            'account_id' => $account->getKey(),
            'short_code' => 'refund',
            'content' => 'We have processed your refund. It should appear within 5 business days.',
        ]);

        CannedResponse::query()->create([
            'account_id' => $account->getKey(),
            'short_code' => 'invoice',
            'content' => 'I have requested your invoice from our finance team and will send it over shortly.',
        ]);

        $conversations = app(ConversationBuilder::class);
        $messages = app(MessageBuilder::class);
        $ago = fn (int $minutes): Carbon => $now->copy()->subMinutes($minutes);

        $this->seedConversation($inbox, $team, $admin, $conversations, $messages, $labels, [
            'name' => 'Grace Wanjiru',
            'email' => 'grace.wanjiru@example.com',
            'phone' => '+251 911 234 567',
            'status' => ConversationStatus::Open,
            'priority' => ConversationPriority::High,
            'assignee' => $agent,
            'label_titles' => ['billing'],
            'messages' => [
                ['from' => 'contact', 'text' => 'Hi, I was charged twice this month for my Growth plan. Could you check invoice INV-1042?', 'at' => $ago(3000)],
                ['from' => 'agent', 'text' => 'Hi Grace, sorry about that — let me check your invoices and get back to you shortly.', 'at' => $ago(2960), 'user' => $agent],
                ['from' => 'contact', 'text' => 'Thank you! I can see the duplicate charge on my card statement.', 'at' => $ago(2925)],
            ],
            'waiting_since' => $ago(2925),
            'first_reply_at' => $ago(2960),
            'note' => 'VIP customer on the Growth plan since March. Prefers short, direct replies.',
            'note_user' => $admin,
        ]);

        $this->seedConversation($inbox, $team, $admin, $conversations, $messages, $labels, [
            'name' => 'Brian Otieno',
            'email' => 'brian.otieno@example.com',
            'phone' => '+254 712 345 678',
            'status' => ConversationStatus::Pending,
            'priority' => ConversationPriority::Medium,
            'assignee' => $admin,
            'label_titles' => ['billing'],
            'messages' => [
                ['from' => 'contact', 'text' => 'Do you support annual billing? Our finance team prefers paying once a year.', 'at' => $ago(1800)],
                ['from' => 'agent', 'text' => 'Hi Brian — yes, annual billing is available on the Growth plan. I can send you a yearly quote today.', 'at' => $ago(1735), 'user' => $admin],
                ['from' => 'contact', 'text' => 'That would be great, please send it to finance@brianlogistics.example.com.', 'at' => $ago(1660)],
                ['from' => 'agent', 'text' => 'Sent! Let us know once your finance team has reviewed it.', 'at' => $ago(1610), 'user' => $admin],
            ],
            'waiting_since' => null,
            'first_reply_at' => $ago(1735),
        ]);

        $this->seedConversation($inbox, $team, $admin, $conversations, $messages, $labels, [
            'name' => 'Hanna Tesfaye',
            'email' => 'hanna.tesfaye@example.com',
            'phone' => '+251 922 345 678',
            'status' => ConversationStatus::Open,
            'priority' => ConversationPriority::Urgent,
            'assignee' => $agent,
            'label_titles' => ['bug'],
            'messages' => [
                ['from' => 'contact', 'text' => 'The contacts CSV export is failing with a 500 error. I need it for a board report this afternoon.', 'at' => $ago(42)],
                ['from' => 'agent', 'text' => 'Thanks Hanna — we can reproduce the export error and are looking into it now. Which export option did you use?', 'at' => $ago(33), 'user' => $agent],
                ['from' => 'contact', 'text' => 'It was the "Export all contacts" option on the Contacts page.', 'at' => $ago(14)],
                ['from' => 'agent', 'text' => 'Reproduced with large contact lists — tracking this as a priority bug.', 'at' => $ago(10), 'user' => $agent, 'private' => true],
            ],
            'waiting_since' => $ago(14),
            'first_reply_at' => $ago(33),
            'note' => 'Finance lead — needs replies before 4pm EAT.',
            'note_user' => $admin,
        ]);

        $this->seedConversation($inbox, $team, $admin, $conversations, $messages, $labels, [
            'name' => 'Dawit Bekele',
            'email' => 'dawit.bekele@example.com',
            'phone' => '+251 913 456 789',
            'status' => ConversationStatus::Resolved,
            'priority' => ConversationPriority::Medium,
            'assignee' => $admin,
            'label_titles' => ['billing', 'refund'],
            'messages' => [
                ['from' => 'contact', 'text' => 'I was charged for the Team plan after downgrading to Starter last week.', 'at' => $ago(5760)],
                ['from' => 'agent', 'text' => 'Hi Dawit — I am sorry about the mix-up. I have submitted a refund for the price difference.', 'at' => $ago(5700), 'user' => $admin],
                ['from' => 'contact', 'text' => 'Thanks. How long does the refund take?', 'at' => $ago(5400)],
                ['from' => 'agent', 'text' => 'It usually appears within 3–5 business days. I have marked this resolved — reply here if it has not landed by Friday.', 'at' => $ago(5345), 'user' => $admin],
            ],
            'waiting_since' => null,
            'first_reply_at' => $ago(5700),
            'note' => 'Refund for duplicate upgrade processed against invoice INV-1039.',
            'note_user' => $admin,
        ]);

        $this->seedConversation($inbox, $team, $admin, $conversations, $messages, $labels, [
            'name' => 'Selam Girma',
            'email' => 'selam.girma@example.com',
            'phone' => '+251 930 456 789',
            'status' => ConversationStatus::Open,
            'priority' => ConversationPriority::Medium,
            'assignee' => null,
            'label_titles' => ['bug'],
            'messages' => [
                ['from' => 'contact', 'text' => 'The chat widget is not appearing on our pricing page — it works on the homepage though.', 'at' => $ago(310)],
                ['from' => 'agent', 'text' => 'Thanks Selam. Could you share the page URL so we can check the embed script?', 'at' => $ago(275), 'user' => $agent],
                ['from' => 'contact', 'text' => 'It is https://selamstores.example.com/pricing. We use Wix.', 'at' => $ago(228)],
                ['from' => 'agent', 'text' => 'Thanks — checking whether the script is only added to the homepage template.', 'at' => $ago(205), 'user' => $agent, 'private' => true],
            ],
            'waiting_since' => $ago(228),
            'first_reply_at' => $ago(275),
        ]);

        $this->seedConversation($inbox, $team, $admin, $conversations, $messages, $labels, [
            'name' => 'Yonas Tadesse',
            'email' => 'yonas.tadesse@example.com',
            'phone' => '+251 911 567 890',
            'status' => ConversationStatus::Pending,
            'priority' => ConversationPriority::Low,
            'assignee' => $admin,
            'label_titles' => ['feature-request'],
            'messages' => [
                ['from' => 'contact', 'text' => 'Would be great to export contacts straight to Excel, not just CSV.', 'at' => $ago(4320)],
                ['from' => 'agent', 'text' => 'Thanks Yonas — CSV export is available today, and I have added your Excel export request to our feature list.', 'at' => $ago(4260), 'user' => $admin],
            ],
            'waiting_since' => null,
            'first_reply_at' => $ago(4260),
        ]);

        $this->seedConversation($inbox, $team, $admin, $conversations, $messages, $labels, [
            'name' => 'Mekdes Alemu',
            'email' => 'mekdes.alemu@example.com',
            'phone' => '+251 918 678 901',
            'status' => ConversationStatus::Resolved,
            'priority' => ConversationPriority::Low,
            'assignee' => $agent,
            'label_titles' => ['onboarding'],
            'messages' => [
                ['from' => 'contact', 'text' => 'How do I add the chat widget to our Wix site?', 'at' => $ago(2160)],
                ['from' => 'agent', 'text' => 'Hi Mekdes — open Settings → Inboxes → Website, copy the embed script, then add it to a Custom Code block in Wix.', 'at' => $ago(2100), 'user' => $agent],
                ['from' => 'contact', 'text' => 'That worked, thank you!', 'at' => $ago(2040)],
                ['from' => 'agent', 'text' => 'Great to hear — I will close this ticket. Reach out if you need anything else.', 'at' => $ago(1980), 'user' => $agent],
            ],
            'waiting_since' => null,
            'first_reply_at' => $ago(2100),
        ]);

        $this->seedConversation($inbox, $team, $admin, $conversations, $messages, $labels, [
            'name' => 'Michael Osei',
            'email' => 'michael.osei@example.com',
            'phone' => '+233 24 123 4567',
            'status' => ConversationStatus::Snoozed,
            'priority' => ConversationPriority::Medium,
            'assignee' => $admin,
            'label_titles' => ['billing'],
            'messages' => [
                ['from' => 'contact', 'text' => 'Could you send me a VAT invoice for last month\'s subscription?', 'at' => $ago(1320)],
                ['from' => 'agent', 'text' => 'Of course — I have requested the VAT invoice from finance and will follow up once it is ready.', 'at' => $ago(1255), 'user' => $admin],
            ],
            'waiting_since' => null,
            'first_reply_at' => $ago(1255),
            'snoozed_until' => $now->copy()->addDays(3),
        ]);
    }

    /**
     * @param  array<string, Label>  $labels
     * @param  array{
     *     name: string,
     *     email: string,
     *     phone: string,
     *     status: ConversationStatus,
     *     priority: ConversationPriority,
     *     assignee: User|null,
     *     label_titles: list<string>,
     *     messages: non-empty-list<array{from: 'contact'|'agent', text: string, at: Carbon, user?: User, private?: bool}>,
     *     waiting_since: Carbon|null,
     *     first_reply_at: Carbon|null,
     *     snoozed_until?: Carbon,
     *     note?: string,
     *     note_user?: User
     * }  $data
     */
    private function seedConversation(
        Inbox $inbox,
        Team $team,
        User $admin,
        ConversationBuilder $conversations,
        MessageBuilder $messages,
        array $labels,
        array $data,
    ): void {
        $lastMessageAt = $data['messages'][array_key_last($data['messages'])]['at'];

        $contact = Contact::query()->create([
            'account_id' => $inbox->account_id,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone_number' => $data['phone'],
            'last_activity_at' => $lastMessageAt,
            'blocked' => false,
        ]);

        $contactInbox = ContactInbox::query()->create([
            'contact_id' => $contact->getKey(),
            'inbox_id' => $inbox->getKey(),
            'source_id' => (string) Str::uuid(),
            'hmac_verified' => true,
        ]);

        $conversation = $conversations->create($inbox, $contact, $contactInbox, [
            'assignee_id' => $data['assignee']?->getKey(),
            'team_id' => $team->getKey(),
            'priority' => $data['priority'],
            'status_changed_at' => $data['messages'][0]['at'],
        ]);

        foreach ($data['messages'] as $payload) {
            $created = $payload['from'] === 'contact'
                ? $messages->incoming($conversation, $contact, $payload['text'])
                : $messages->outgoing(
                    $conversation,
                    $payload['user'] ?? $admin,
                    $payload['text'],
                    $payload['private'] ?? false,
                );

            $created->forceFill([
                'created_at' => $payload['at'],
                'updated_at' => $payload['at'],
            ])->save();
        }

        $conversation->forceFill([
            'status' => $data['status'],
            'priority' => $data['priority'],
            'assignee_id' => $data['assignee']?->getKey(),
            'team_id' => $team->getKey(),
            'last_activity_at' => $lastMessageAt,
            'last_message_at' => $lastMessageAt,
            'waiting_since' => $data['waiting_since'],
            'first_reply_created_at' => $data['first_reply_at'],
            'snoozed_until' => $data['snoozed_until'] ?? null,
            'status_changed_at' => $lastMessageAt,
        ])->save();

        $conversation->labels()->sync(
            array_map(
                fn (string $title): int => $labels[$title]->getKey(),
                $data['label_titles'],
            ),
        );

        $contact->forceFill(['last_activity_at' => $lastMessageAt])->save();

        if (isset($data['note'])) {
            $note = Note::query()->create([
                'account_id' => $inbox->account_id,
                'contact_id' => $contact->getKey(),
                'user_id' => ($data['note_user'] ?? $admin)->getKey(),
                'content' => $data['note'],
            ]);

            $note->forceFill([
                'created_at' => $lastMessageAt,
                'updated_at' => $lastMessageAt,
            ])->save();
        }
    }
}
