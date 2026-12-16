<?php

namespace App\Http\Requests\Admin;

use App\Models\Account;
use App\Models\Label;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLabelRequest extends FormRequest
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
        $label = $this->route('label');
        $account = $this->attributes->get('account');
        $accountId = $account instanceof Account
            ? $account->getKey()
            : ($label instanceof Label ? $label->account_id : null);

        return [
            'title' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('labels', 'title')
                    ->where('account_id', $accountId)
                    ->ignore($label instanceof Label ? $label->getKey() : null),
            ],
            'color' => ['sometimes', 'required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
