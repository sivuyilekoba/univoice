<?php

namespace App\Http\Requests\Agent;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InboxIndexRequest extends FormRequest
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
        return [
            'scope' => ['sometimes', 'string', Rule::in(['all', 'me', 'unassigned'])],
            'status' => ['sometimes', 'string', Rule::in(['all', 'open', 'pending', 'resolved', 'snoozed'])],
            'sort' => ['sometimes', 'string', Rule::in(['latest', 'oldest'])],
        ];
    }

    /**
     * The normalised filters the desk list should apply.
     *
     * @return array{scope: string, status: string, sort: string}
     */
    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'scope' => $validated['scope'] ?? 'all',
            'status' => $validated['status'] ?? 'open',
            'sort' => $validated['sort'] ?? 'latest',
        ];
    }
}
