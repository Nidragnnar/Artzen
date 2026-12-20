<?php

namespace App\Http\Requests\Portfolio;

use App\Enums\WorkspacePermission;
use App\Models\PortfolioProfile;
use App\Rules\WorkspaceImage;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PortfolioProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('slug'))) {
            $this->merge(['slug' => mb_strtolower(trim($this->input('slug'), " \t\n@"))]);
        }
    }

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
        $current = PortfolioProfile::query()->value('id');

        return [
            'slug' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                Rule::notIn(PortfolioProfile::RESERVED),
                Rule::unique('portfolio_profiles', 'slug')->ignore($current)],
            'display_name' => ['required', 'string', 'max:80'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'avatar_file_id' => ['nullable', 'uuid', new WorkspaceImage],
            'banner_file_id' => ['nullable', 'uuid', new WorkspaceImage],
            'social_links' => ['present', 'array', 'max:8'],
            'social_links.*.label' => ['required', 'string', 'max:40'],
            'social_links.*.url' => ['required', 'string', 'max:255', 'url:http,https'],
            'is_published' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => __('Use só letras minúsculas, números e hífens (ex.: ana-pixel).'),
            'slug.not_in' => __('Esse endereço é reservado. Escolha outro.'),
            'slug.unique' => __('Esse endereço já está em uso.'),
            'social_links.*.url.url' => __('Use um link completo, começando com https://'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'slug' => __('endereço'),
            'display_name' => __('nome de exibição'),
            'bio' => __('biografia'),
            'social_links.*.label' => __('nome da rede'),
            'social_links.*.url' => __('link'),
        ];
    }
}
