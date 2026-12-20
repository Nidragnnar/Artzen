<?php

// Planos comerciais. Preços e limites configuráveis aqui (e por variáveis de ambiente).
// Limite null = ilimitado. Preços em centavos, com moeda explícita.
return [
    // Plano de quem não tem assinatura vigente
    'default' => 'free',

    // Teste grátis do Pro, uma vez por workspace (0 desliga)
    'trial_days' => (int) env('PLANS_TRIAL_DAYS', 14),
    'trial_plan' => 'pro',

    // Enquanto não há pagamento online: como assinar
    'contact' => env('BILLING_CONTACT'),

    'plans' => [
        'free' => [
            'name' => 'Free',
            'price' => ['amount' => 0, 'currency' => 'USD'],
            'available' => true,
            'limits' => [
                'active_commissions' => (int) env('PLANS_FREE_ACTIVE_COMMISSIONS', 5),
                'clients' => (int) env('PLANS_FREE_CLIENTS', 10),
                'storage_mb' => (int) env('PLANS_FREE_STORAGE_MB', 500),
                'portfolio_items' => (int) env('PLANS_FREE_PORTFOLIO_ITEMS', 12),
                'members' => 1,
            ],
            'features' => [],
        ],
        'pro' => [
            'name' => 'Pro',
            'price' => ['amount' => (int) env('PLANS_PRO_PRICE_CENTS', 500), 'currency' => 'USD'],
            'available' => true,
            'limits' => [
                'active_commissions' => null,
                'clients' => null,
                'storage_mb' => (int) env('PLANS_PRO_STORAGE_MB', 10240),
                'portfolio_items' => null,
                'members' => 1,
            ],
            'features' => ['client_portal', 'finance_annual', 'portfolio_custom'],
        ],
        'studio' => [
            'name' => 'Studio',
            'price' => ['amount' => (int) env('PLANS_STUDIO_PRICE_CENTS', 1200), 'currency' => 'USD'],
            // Equipe (convites e permissões) ainda não existe: o plano aparece como "em breve"
            'available' => false,
            'limits' => [
                'active_commissions' => null,
                'clients' => null,
                'storage_mb' => (int) env('PLANS_STUDIO_STORAGE_MB', 51200),
                'portfolio_items' => null,
                'members' => 5,
            ],
            'features' => ['client_portal', 'finance_annual', 'portfolio_custom'],
        ],
    ],
];
