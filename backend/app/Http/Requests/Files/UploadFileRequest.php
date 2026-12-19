<?php

namespace App\Http\Requests\Files;

use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Envio de arquivo (multipart). Tipo real é conferido depois pelo FileInspector.
class UploadFileRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $workspaceId = app(CurrentWorkspace::class)->id();
        $extensions = implode(',', array_keys(config('files.types')));

        return [
            'file' => ['required', 'file', 'max:'.(config('files.max_upload_mb') * 1024), "extensions:$extensions"],
            'commission_id' => ['nullable', 'uuid', Rule::exists('commissions', 'id')->where('workspace_id', $workspaceId)->whereNull('deleted_at')],
            'client_id' => ['nullable', 'uuid', Rule::exists('clients', 'id')->where('workspace_id', $workspaceId)->whereNull('deleted_at')],
            'tags' => ['sometimes', 'array', 'max:10'],
            'tags.*' => ['string', 'max:40'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['file' => __('arquivo'), 'commission_id' => __('comissão'), 'client_id' => __('cliente')];
    }
}
