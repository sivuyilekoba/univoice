<?php

namespace App\Models\Channel;

use App\Contracts\Channel;
use App\Models\Inbox;
use App\Models\Message;
use Database\Factories\Channel\WebWidgetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * @property string|null $website_url
 * @property string $website_token
 * @property string $widget_color
 * @property string|null $welcome_title
 * @property string|null $welcome_tagline
 * @property string $reply_time
 * @property bool $pre_chat_form_enabled
 * @property array<string, bool>|null $pre_chat_form_options
 */
#[Fillable([
    'website_url',
    'website_token',
    'widget_color',
    'welcome_title',
    'welcome_tagline',
    'reply_time',
    'pre_chat_form_enabled',
    'pre_chat_form_options',
])]
class WebWidget extends Model implements Channel
{
    /** @use HasFactory<WebWidgetFactory> */
    use HasFactory;

    protected $table = 'web_widget_channels';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pre_chat_form_enabled' => 'boolean',
            'pre_chat_form_options' => 'array',
        ];
    }

    /**
     * @return MorphOne<Inbox, $this>
     */
    public function inbox(): MorphOne
    {
        return $this->morphOne(Inbox::class, 'channel');
    }

    public function type(): string
    {
        return 'web_widget';
    }

    public function displayName(): string
    {
        return 'Website';
    }

    public function send(Message $message): void
    {
        // In-app channel: the visitor receives the reply through polling.
    }
}
