<?php

namespace App\Services\Billing;

/**
 * Lista do que cada plano oferece, montada a partir dos limites configurados
 * (o texto acompanha a config: mudar um limite muda a página de preços).
 */
class PlanHighlights
{
    /**
     * @param  array{limits: array<string, ?int>, features: list<string>}  $plan
     * @return list<string>
     */
    public static function for(array $plan): array
    {
        $l = $plan['limits'];
        $items = [
            $l['active_commissions'] === null ? __('Comissões ilimitadas') : __('Até :n comissões ativas', ['n' => $l['active_commissions']]),
            $l['clients'] === null ? __('Clientes ilimitados') : __('Até :n clientes', ['n' => $l['clients']]),
            __(':size de arquivos', ['size' => self::size($l['storage_mb'])]),
            $l['portfolio_items'] === null ? __('Portfólio sem limite de trabalhos') : __('Portfólio com até :n trabalhos', ['n' => $l['portfolio_items']]),
        ];
        if (($l['members'] ?? 1) > 1) {
            $items[] = __('Equipe com até :n integrantes', ['n' => $l['members']]);
        }
        foreach ($plan['features'] as $feature) {
            $items[] = __("plans.highlight.$feature");
        }

        return $items;
    }

    private static function size(?int $mb): string
    {
        if ($mb === null) {
            return __('Armazenamento ilimitado');
        }

        return $mb >= 1024 ? rtrim(rtrim(number_format($mb / 1024, 1, ',', ''), '0'), ',').' GB' : "$mb MB";
    }
}
