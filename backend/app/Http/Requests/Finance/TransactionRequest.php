<?php

namespace App\Http\Requests\Finance;

use App\Enums\Currency;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Enums\WorkspacePermission;
use App\Models\Commission;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// Criar (POST) e editar (PUT/PATCH) receita ou despesa
class TransactionRequest extends FormRequest
{
    // Sem a permissão, recusa antes de validar (não revela as regras do formulário)
    public function authorize(CurrentWorkspace $current): bool
    {
        return $current->can(WorkspacePermission::Finance);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $required = $this->isMethod('patch') ? 'sometimes' : 'required';
        $workspaceId = app(CurrentWorkspace::class)->id();

        return [
            'type' => [$required, Rule::enum(TransactionType::class)],
            'status' => ['sometimes', Rule::enum(TransactionStatus::class)],
            'description' => [$required, 'string', 'max:160'],
            // Centavos, sempre positivo (até 10 bilhões na moeda)
            'amount' => [$required, 'integer', 'min:1', 'max:1000000000000'],
            'currency' => ['sometimes', Rule::enum(Currency::class)],
            'occurred_on' => [$required, 'date_format:Y-m-d'],
            'category' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'commission_id' => ['nullable', 'uuid', Rule::exists('commissions', 'id')->where('workspace_id', $workspaceId)->whereNull('deleted_at')],
            'client_id' => ['nullable', 'uuid', Rule::exists('clients', 'id')->where('workspace_id', $workspaceId)->whereNull('deleted_at')],
        ];
    }

    /**
     * Ligada a uma comissão: mesma moeda e mesmo cliente dela (sem conversão cambial).
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || ! $this->filled('commission_id')) {
                return;
            }
            $commission = Commission::query()->find($this->input('commission_id'));
            if ($commission === null) {
                return;
            }
            if ($this->filled('currency') && $this->input('currency') !== $commission->currency->value) {
                $validator->errors()->add('currency', __('A moeda precisa ser a mesma da comissão (:currency).', ['currency' => $commission->currency->value]));
            }
            if ($this->filled('client_id') && $this->input('client_id') !== $commission->client_id) {
                $validator->errors()->add('client_id', __('O cliente precisa ser o mesmo da comissão.'));
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => __('tipo'),
            'description' => __('descrição'),
            'amount' => __('valor'),
            'currency' => __('moeda'),
            'occurred_on' => __('data'),
            'category' => __('categoria'),
            'notes' => __('observações'),
            'commission_id' => __('comissão'),
            'client_id' => __('cliente'),
        ];
    }
}
