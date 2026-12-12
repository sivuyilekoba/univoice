<?php

namespace App\Services\Conversations;

use App\Models\Conversation;
use App\Models\Team;
use App\Models\User;
use App\Services\Messages\MessageBuilder;
use InvalidArgumentException;

class ConversationAssignmentService
{
    public function __construct(protected MessageBuilder $messages) {}

    public function assignAgent(Conversation $conversation, ?User $assignee): Conversation
    {
        if ($assignee !== null && $assignee->accountUserFor($conversation->account_id) === null) {
            throw new InvalidArgumentException('The assignee does not belong to this account.');
        }

        $conversation->assignee_id = $assignee?->getKey();
        $conversation->save();

        $this->messages->activity(
            $conversation,
            $assignee === null
                ? 'Conversation unassigned'
                : 'Conversation assigned to '.$assignee->availableName(),
        );

        return $conversation;
    }

    public function assignTeam(Conversation $conversation, ?Team $team): Conversation
    {
        if ($team !== null && $team->account_id !== $conversation->account_id) {
            throw new InvalidArgumentException('The team does not belong to this account.');
        }

        $conversation->team_id = $team?->getKey();
        $conversation->save();

        $this->messages->activity(
            $conversation,
            $team === null
                ? 'Team removed from conversation'
                : 'Conversation assigned to team '.$team->name,
        );

        return $conversation;
    }
}
