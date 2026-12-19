<?php

namespace App\Http\Requests\Commissions;

use App\Enums\CommissionStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeStatusRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(CommissionStatus::class)],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
