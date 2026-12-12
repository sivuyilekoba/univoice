<?php

namespace App\Http\Requests\Agent;

use App\Models\Conversation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateConversationAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $conversation = $this->route('conversation');
        $accountId = $conversation instanceof Conversation
            ? $conversation->account_id
            : $this->attributes->get('account')?->getKey();

        return [
            'assignee_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('account_users', 'user_id')->where('account_id', $accountId),
            ],
            'team_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('teams', 'id')->where('account_id', $accountId),
            ],
        ];
    }
}
