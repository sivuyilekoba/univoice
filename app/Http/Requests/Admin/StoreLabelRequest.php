<?php

namespace App\Http\Requests\Admin;

use App\Models\Account;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLabelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $title = $this->input('title');
        $color = $this->input('color');
        $description = $this->input('description');

        $this->merge([
            'title' => is_string($title) ? trim($title) : $title,
            'color' => is_string($color) ? trim($color) : $color,
            'description' => is_string($description) ? (trim($description) ?: null) : $description,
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
            'title' => [
                'required',
                'string',
                'max:255',
                Rule::unique('labels', 'title')->where('account_id', $accountId),
            ],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
