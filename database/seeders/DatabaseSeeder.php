<?php

namespace Database\Seeders;

use App\Enums\Availability;
use App\Enums\ConversationStatus;
use App\Models\Account;
use App\Models\CannedResponse;
use App\Models\Contact;
use App\Models\ContactInbox;
use App\Models\Inbox;
use App\Models\Label;
use App\Models\Team;
use App\Models\User;
use App\Services\Conversations\ConversationBuilder;
use App\Services\Messages\MessageBuilder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $account = Account::query()->create([
            'name' => 'Univoice',
            'slug' => 'univoice',
            'support_email' => 'support@univoice.test',
            'settings' => [],
        ]);

        $admin = User::factory()->administratorOf($account)->create([
            'name' => 'Amina Yusuf',
            'email' => 'admin@univoice.test',
            'availability' => Availability::Online,
        ]);

        $agent = User::factory()->agentOf($account)->create([
            'name' => 'Daniel Mwangi',
            'email' => 'agent@univoice.test',
            'availability' => Availability::Online,
        ]);

        $inbox = Inbox::factory()
            ->for($account)
            ->webWidget([
                'website_url' => 'https://univoice.test',
                'welcome_title' => 'Welcome to Univoice',
                'welcome_tagline' => 'Ask us anything and we will reply shortly.',
                'pre_chat_form_enabled' => true,
                'pre_chat_form_options' => ['require_email' => true],
            ])
            ->create(['name' => 'Website']);

        $inbox->members()->attach([$admin->getKey(), $agent->getKey()]);

        $team = Team::factory()->create([
            'account_id' => $account->getKey(),
            'name' => 'Support',
        ]);

        $team->members()->attach([$admin->getKey(), $agent->getKey()]);

        $labels = collect([
            ['title' => 'billing', 'color' => '#e54666'],
            ['title' => 'bug', 'color' => '#f76b15'],
            ['title' => 'feature-request', 'color' => '#3e63dd'],
        ])->map(fn (array $label): Label => Label::query()->create([
            'account_id' => $account->getKey(),
            ...$label,
        ]));

        CannedResponse::factory()->create([
            'account_id' => $account->getKey(),
            'short_code' => 'greeting',
            'content' => 'Hi! Thanks for reaching out — how can we help today?',
        ]);

        CannedResponse::factory()->create([
            'account_id' => $account->getKey(),
            'short_code' => 'refund',
            'content' => 'We have processed your refund. It should appear within 5 business days.',
        ]);

        $contact = Contact::factory()->create([
            'account_id' => $account->getKey(),
            'name' => 'Grace Wanjiru',
            'email' => 'grace@example.test',
        ]);

        $contactInbox = ContactInbox::query()->create([
            'contact_id' => $contact->getKey(),
            'inbox_id' => $inbox->getKey(),
            'source_id' => (string) Str::uuid(),
            'hmac_verified' => true,
        ]);

        $conversations = app(ConversationBuilder::class);
        $messages = app(MessageBuilder::class);

        $conversation = $conversations->create($inbox, $contact, $contactInbox);
        $conversation->labels()->sync($labels->take(1)->pluck('id'));

        $messages->incoming($conversation, $contact, 'Hi, I was charged twice this month.');
        $messages->outgoing($conversation, $agent, 'Hi Grace, sorry about that — let me check your invoices.');
        $messages->incoming($conversation, $contact, 'Thank you!');

        $second = Contact::factory()->create([
            'account_id' => $account->getKey(),
            'name' => 'Brian Otieno',
            'email' => 'brian@example.test',
        ]);

        $secondContactInbox = ContactInbox::query()->create([
            'contact_id' => $second->getKey(),
            'inbox_id' => $inbox->getKey(),
            'source_id' => (string) Str::uuid(),
        ]);

        $pending = $conversations->create($inbox, $second, $secondContactInbox, [
            'status' => ConversationStatus::Pending,
        ]);

        $messages->incoming($pending, $second, 'Do you support annual billing?');
    }
}
