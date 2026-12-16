<?php

namespace App\Http\Requests\Admin;

use App\Models\Account;
use App\Models\Inbox;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInboxRequest extends FormRequest
{
    public const REPLY_TIMES = ['in_a_few_minutes', 'in_an_hour', 'in_a_day'];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $inbox = $this->route('inbox');
        $account = $this->attributes->get('account');
        $accountId = $account instanceof Account
            ? $account->getKey()
            : ($inbox instanceof Inbox ? $inbox->account_id : null);

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'enable_auto_assignment' => ['sometimes', 'boolean'],
            'greeting_enabled' => ['sometimes', 'boolean'],
            'greeting_message' => ['nullable', 'string', 'max:2000'],
            'timezone' => ['sometimes', 'required', 'string', 'max:64'],
            'member_ids' => ['sometimes', 'array'],
            'member_ids.*' => [
                'integer',
                Rule::exists('account_users', 'user_id')->where('account_id', $accountId),
            ],
            'website_url' => ['nullable', 'url', 'max:255'],
            'widget_color' => ['sometimes', 'required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'welcome_title' => ['nullable', 'string', 'max:255'],
            'welcome_tagline' => ['nullable', 'string', 'max:255'],
            'reply_time' => ['sometimes', 'required', 'string', Rule::in(self::REPLY_TIMES)],
            'pre_chat_form_enabled' => ['sometimes', 'boolean'],
            'require_email' => ['sometimes', 'boolean'],
        ];
    }
}
