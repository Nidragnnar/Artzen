<?php

namespace App\Http\Requests\Tasks;

use App\Enums\TaskColumn;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Destino do cartão: coluna e vizinhos (cartão de cima e de baixo) depois de soltar
class MoveTaskRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'column' => ['required', Rule::enum(TaskColumn::class)],
            'after_id' => ['nullable', 'uuid'],
            'before_id' => ['nullable', 'uuid'],
        ];
    }
}
