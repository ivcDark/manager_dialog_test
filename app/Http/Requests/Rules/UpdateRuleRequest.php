<?php

declare(strict_types=1);

namespace App\Http\Requests\Rules;

use App\Enums\Severity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'severity' => ['required', Rule::enum(Severity::class)],
            'is_active' => ['nullable', 'boolean'],
            'config' => ['nullable', 'array'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Укажите название правила.',
            'severity.required' => 'Укажите критичность.',
            'severity.enum' => 'Некорректное значение критичности.',
        ];
    }
}
