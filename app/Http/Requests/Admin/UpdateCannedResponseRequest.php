<?php

namespace App\Http\Requests\Admin;

use App\Models\Account;
use App\Models\CannedResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCannedResponseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $shortCode = $this->input('short_code');

        if (is_string($shortCode)) {
            $this->merge(['short_code' => mb_strtolower(trim($shortCode))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $cannedResponse = $this->route('cannedResponse');
        $account = $this->attributes->get('account');
        $accountId = $account instanceof Account
            ? $account->getKey()
            : ($cannedResponse instanceof CannedResponse ? $cannedResponse->account_id : null);

        return [
            'short_code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                'regex:/^[a-z0-9_-]+$/',
                Rule::unique('canned_responses', 'short_code')
                    ->where('account_id', $accountId)
                    ->ignore($cannedResponse instanceof CannedResponse ? $cannedResponse->getKey() : null),
            ],
            'content' => ['sometimes', 'required', 'string', 'max:5000'],
        ];
    }
}
