<?php

namespace App\Http\Requests\Files;

use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Renomear, organizar por comissão/cliente e marcar tags
class UpdateFileRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $workspaceId = app(CurrentWorkspace::class)->id();

        return [
            'original_name' => ['sometimes', 'string', 'max:200', 'not_regex:/[\\\\\/\x00-\x1F]/'],
            'commission_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('commissions', 'id')->where('workspace_id', $workspaceId)->whereNull('deleted_at')],
            'client_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('clients', 'id')->where('workspace_id', $workspaceId)->whereNull('deleted_at')],
            'client_visible' => ['sometimes', 'boolean'],
            'tags' => ['sometimes', 'array', 'max:10'],
            'tags.*' => ['string', 'max:40'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['original_name' => __('nome'), 'commission_id' => __('comissão'), 'client_id' => __('cliente')];
    }
}
