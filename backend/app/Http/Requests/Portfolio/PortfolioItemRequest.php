<?php

namespace App\Http\Requests\Portfolio;

use App\Enums\WorkspacePermission;
use App\Rules\WorkspaceImage;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Foundation\Http\FormRequest;

class PortfolioItemRequest extends FormRequest
{
    // Sem a permissão de portfólio, recusa antes de validar
    public function authorize(CurrentWorkspace $current): bool
    {
        return $current->can(WorkspacePermission::Portfolio);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $sometimes = $this->isMethod('PATCH') ? ['sometimes'] : [];

        return [
            'title' => [...$sometimes, 'required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category' => ['nullable', 'string', 'max:60'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_public' => ['sometimes', 'boolean'],
            'cover_file_id' => [...$sometimes, 'required', 'uuid', new WorkspaceImage],
            'image_ids' => ['sometimes', 'array', 'max:20'],
            'image_ids.*' => ['uuid', 'distinct', new WorkspaceImage],
            'tags' => ['sometimes', 'array', 'max:10'],
            'tags.*' => ['string', 'max:40'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => __('título'),
            'description' => __('descrição'),
            'category' => __('categoria'),
            'cover_file_id' => __('imagem de capa'),
            'image_ids' => __('imagens'),
        ];
    }
}
