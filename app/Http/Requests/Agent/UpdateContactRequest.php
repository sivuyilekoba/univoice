<?php

namespace App\Http\Requests\Agent;

use App\Models\Account;
use App\Models\Contact;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class UpdateContactRequest extends FormRequest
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
        $contact = $this->route('contact');
        $contactId = $contact instanceof Contact ? $contact->getKey() : null;

        $account = $this->attributes->get('account');
        $accountId = $account instanceof Account
            ? $account->getKey()
            : ($contact instanceof Contact ? $contact->account_id : null);

        $unique = static fn (string $column): Unique => Rule::unique('contacts', $column)
            ->where('account_id', $accountId)
            ->ignore($contactId);

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', $unique('email')],
            'phone_number' => [
                'sometimes',
                'nullable',
                'string',
                'max:32',
                'regex:/^\+[1-9]\d{1,14}$/',
                $unique('phone_number'),
            ],
            'identifier' => ['sometimes', 'nullable', 'string', 'max:255', $unique('identifier')],
        ];
    }
}
