<?php

namespace App\Http\Requests\Agent;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DraftAiReplyRequest extends FormRequest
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
            'instruction' => ['nullable', 'string', 'max:500'],
            'tone' => ['nullable', 'string', Rule::in(['friendly', 'professional', 'concise'])],
            'draft' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
