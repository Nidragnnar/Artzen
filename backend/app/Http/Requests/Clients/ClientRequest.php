<?php

namespace App\Http\Requests\Clients;

use App\Enums\ContactPlatform;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Criar (POST) e editar (PUT/PATCH) cliente; a autorização fica no controller (Policy)
class ClientRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $required = $this->isMethod('patch') ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'string', 'max:120'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'username' => ['nullable', 'string', 'max:80'],
            'contact_platform' => ['nullable', Rule::enum(ContactPlatform::class)],
            'phone' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'username' => __('nome de usuário'),
            'contact_platform' => __('plataforma de contato'),
            'phone' => __('telefone'),
            'notes' => __('observações'),
        ];
    }
}
