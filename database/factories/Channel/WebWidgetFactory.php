<?php

namespace Database\Factories\Channel;

use App\Models\Channel\WebWidget;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WebWidget>
 */
class WebWidgetFactory extends Factory
{
    protected $model = WebWidget::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'website_url' => fake()->url(),
            'website_token' => Str::uuid()->toString(),
            'widget_color' => '#2867E4',
            'welcome_title' => 'Hi there!',
            'welcome_tagline' => 'Ask us anything, we usually reply in a few minutes.',
            'reply_time' => 'in_a_few_minutes',
            'pre_chat_form_enabled' => false,
            'pre_chat_form_options' => [],
        ];
    }
}
