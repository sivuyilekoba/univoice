<?php

namespace App\Http\Requests\Widget;

use App\Models\Channel\WebWidget;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StartWidgetSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $channel = WebWidget::query()
            ->where('website_token', (string) $this->route('token'))
            ->first();

        $requiresEmail = (bool) data_get($channel?->pre_chat_form_options, 'require_email', false);

        return [
            'name' => ['nullable', 'string', 'max:255'],
            'email' => [
                'nullable',
                Rule::requiredIf($requiresEmail),
                'email',
                'max:255',
            ],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
