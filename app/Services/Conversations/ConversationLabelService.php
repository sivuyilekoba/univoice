<?php

namespace App\Services\Conversations;

use App\Models\Conversation;
use App\Models\Label;
use App\Services\Messages\MessageBuilder;

class ConversationLabelService
{
    public function __construct(protected MessageBuilder $messages) {}

    /**
     * @param  array<int, int>  $labelIds
     */
    public function sync(Conversation $conversation, array $labelIds): Conversation
    {
        $existing = $conversation->labels()->pluck('labels.id')->all();

        $conversation->labels()->sync($labelIds);
        $conversation->unsetRelation('labels');

        $added = array_diff($labelIds, $existing);
        $removed = array_diff($existing, $labelIds);

        $titles = Label::query()->whereKey($added)->pluck('title');

        foreach ($titles as $title) {
            $this->messages->activity($conversation, "Added label {$title}");
        }

        $removedTitles = Label::query()->whereKey($removed)->pluck('title');

        foreach ($removedTitles as $title) {
            $this->messages->activity($conversation, "Removed label {$title}");
        }

        return $conversation;
    }
}
