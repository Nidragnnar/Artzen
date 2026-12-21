<?php

namespace App\Http\Requests\Commissions;

use App\Enums\CommissionStatus;
use App\Enums\Currency;
use App\Enums\Priority;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Criar (POST) e editar (PUT/PATCH) comissão. Status muda só pelo endpoint próprio.
class CommissionRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $creating = $this->isMethod('post');
        $required = $this->isMethod('patch') ? 'sometimes' : 'required';
        $workspaceId = app(CurrentWorkspace::class)->id();

        $rules = [
            // Só clientes ativos do próprio workspace
            'client_id' => [$required, 'uuid', Rule::exists('clients', 'id')->where('workspace_id', $workspaceId)->whereNull('deleted_at')],
            'title' => [$required, 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:10000'],
            'category' => ['nullable', 'string', 'max:60'],
            // Centavos (até 10 bilhões na moeda)
            'price_amount' => ['sometimes', 'integer', 'min:0', 'max:1000000000000'],
            'currency' => ['sometimes', Rule::enum(Currency::class)],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            // Responsável: só quem está na equipe deste estúdio
            'assignee_id' => ['nullable', 'uuid', Rule::exists('workspace_members', 'user_id')->where('workspace_id', $workspaceId)],
            'priority' => ['sometimes', Rule::enum(Priority::class)],
            'internal_notes' => ['nullable', 'string', 'max:10000'],
            'delivery_info' => ['nullable', 'string', 'max:5000'],
            'references' => ['sometimes', 'array', 'max:20'],
            'references.*.url' => ['required', 'url:http,https', 'max:2048'],
            'references.*.label' => ['nullable', 'string', 'max:120'],
        ];

        if ($creating) {
            // Pedido que já chegou aceito, por exemplo; nunca nasce encerrado
            $rules['status'] = ['sometimes', Rule::enum(CommissionStatus::class)->except([CommissionStatus::Cancelled, CommissionStatus::Delivered])];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'client_id' => __('cliente'),
            'title' => __('título'),
            'category' => __('categoria'),
            'price_amount' => __('preço'),
            'currency' => __('moeda'),
            'due_date' => __('prazo'),
            'assignee_id' => __('responsável'),
            'priority' => __('prioridade'),
            'internal_notes' => __('observações internas'),
            'delivery_info' => __('informações de entrega'),
            'references' => __('referências'),
            'references.*.url' => __('link da referência'),
            'references.*.label' => __('nome da referência'),
        ];
    }
}
