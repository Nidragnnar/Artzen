<?php

namespace App\Http\Requests\Tasks;

use App\Enums\Priority;
use App\Enums\TaskColumn;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Criar (POST) e editar (PUT/PATCH) tarefa. Coluna e ordem mudam pelo endpoint de mover.
class TaskRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $required = $this->isMethod('patch') ? 'sometimes' : 'required';
        $workspaceId = app(CurrentWorkspace::class)->id();

        $rules = [
            'title' => [$required, 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:10000'],
            'commission_id' => ['nullable', 'uuid', Rule::exists('commissions', 'id')->where('workspace_id', $workspaceId)->whereNull('deleted_at')],
            'priority' => ['sometimes', Rule::enum(Priority::class)],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            // Responsável: só quem está na equipe deste estúdio
            'assignee_id' => ['nullable', 'uuid', Rule::exists('workspace_members', 'user_id')->where('workspace_id', $workspaceId)],
        ];

        if ($this->isMethod('post')) {
            $rules['column'] = ['sometimes', Rule::enum(TaskColumn::class)];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => __('título'),
            'commission_id' => __('comissão'),
            'priority' => __('prioridade'),
            'due_date' => __('prazo'),
            'assignee_id' => __('responsável'),
            'column' => __('coluna'),
        ];
    }
}
