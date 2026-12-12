<?php

namespace App\Http\Requests\Agent;

use App\Models\Conversation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateConversationLabelsRequest extends FormRequest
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
            'labels' => ['present', 'array'],
            'labels.*' => [
                'integer',
                Rule::exists('labels', 'id')->where('account_id', $accountId),
            ],
        ];
    }
}
