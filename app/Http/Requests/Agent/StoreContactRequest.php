<?php

namespace App\Http\Requests\Agent;

use App\Models\Account;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        $name = $this->input('name');
        $identifier = $this->input('identifier');
        $phone = $this->input('phone_number');

        $this->merge([
            'name' => is_string($name) ? trim($name) : $name,
            'email' => is_string($email) ? (trim(mb_strtolower($email)) ?: null) : $email,
            'phone_number' => is_string($phone) ? (trim($phone) ?: null) : $phone,
            'identifier' => is_string($identifier) ? (trim($identifier) ?: null) : $identifier,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $account = $this->attributes->get('account');
        $accountId = $account instanceof Account ? $account->getKey() : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('contacts', 'email')->where('account_id', $accountId),
            ],
            'phone_number' => [
                'nullable',
                'string',
                'max:32',
                'regex:/^\+[1-9]\d{1,14}$/',
                Rule::unique('contacts', 'phone_number')->where('account_id', $accountId),
            ],
            'identifier' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('contacts', 'identifier')->where('account_id', $accountId),
            ],
        ];
    }
}
