<?php

namespace App\Services\Billing;

/**
 * Catálogo de planos (config/plans.php): nomes, preços, limites e recursos.
 */
class PlanCatalog
{
    /**
     * @return array<string, array{name: string, price: array{amount: int, currency: string}, stripe_price?: ?string, available: bool, limits: array<string, ?int>, features: list<string>}>
     */
    public function all(): array
    {
        return config('plans.plans');
    }

    public function exists(string $code): bool
    {
        return array_key_exists($code, $this->all());
    }

    /**
     * @return array{name: string, price: array{amount: int, currency: string}, stripe_price?: ?string, available: bool, limits: array<string, ?int>, features: list<string>}
     */
    public function get(string $code): array
    {
        return $this->all()[$code] ?? $this->all()[$this->default()];
    }

    public function default(): string
    {
        return (string) config('plans.default');
    }

    public function limit(string $code, string $key): ?int
    {
        return $this->get($code)['limits'][$key] ?? null;
    }

    public function has(string $code, string $feature): bool
    {
        return in_array($feature, $this->get($code)['features'], true);
    }

    /**
     * Formato público (landing e tela de planos).
     *
     * @return list<array<string, mixed>>
     */
    public function toArray(): array
    {
        $list = [];
        foreach ($this->all() as $code => $plan) {
            // Id do preço no Stripe fica só no servidor
            unset($plan['stripe_price']);
            $list[] = ['code' => $code, ...$plan, 'highlights' => PlanHighlights::for($plan)];
        }

        return $list;
    }
}
