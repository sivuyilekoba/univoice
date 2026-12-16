<?php

namespace App\Http\Requests\Admin;

use App\Models\Account;
use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeamRequest extends FormRequest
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
        $team = $this->route('team');
        $account = $this->attributes->get('account');
        $accountId = $account instanceof Account
            ? $account->getKey()
            : ($team instanceof Team ? $team->account_id : null);

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('teams', 'name')
                    ->where('account_id', $accountId)
                    ->ignore($team instanceof Team ? $team->getKey() : null),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'allow_auto_assign' => ['sometimes', 'boolean'],
            'member_ids' => ['sometimes', 'array'],
            'member_ids.*' => [
                'integer',
                Rule::exists('account_users', 'user_id')->where('account_id', $accountId),
            ],
        ];
    }
}
