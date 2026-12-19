<?php

namespace App\Http\Requests\Commissions;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

// Nota ou atualização de progresso; precisa de texto ou de porcentagem
class StoreCommissionUpdateRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['nullable', 'required_without:progress_percent', 'string', 'max:5000'],
            'progress_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'visible_to_client' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'body' => __('texto'),
            'progress_percent' => __('progresso'),
        ];
    }
}
