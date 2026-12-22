<?php

namespace App\Http\Requests\Workspaces;

use App\Enums\Currency;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Novo estúdio da própria pessoa (ADR 0019)
class StoreWorkspaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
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
            'name' => __('nome do estúdio'),
            'default_currency' => __('moeda padrão'),
            'timezone' => __('fuso horário'),
        ];
    }
}
