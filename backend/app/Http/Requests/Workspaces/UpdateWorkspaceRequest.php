<?php

namespace App\Http\Requests\Workspaces;

use App\Enums\Currency;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorkspaceRequest extends FormRequest
{
    public function authorize(CurrentWorkspace $current): bool
    {
        return $this->user()?->can('update', $current->workspace()) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'default_currency' => ['sometimes', 'required', Rule::enum(Currency::class)],
            'timezone' => ['sometimes', 'required', 'string', 'timezone:all'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'default_currency' => __('moeda padrão'),
            'timezone' => __('fuso horário'),
        ];
    }
}
