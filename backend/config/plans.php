<?php

// Planos comerciais. Preços e limites configuráveis aqui (e por variáveis de ambiente).
// Limite null = ilimitado. Preços em centavos, com moeda explícita.
return [
    // Plano de quem não tem assinatura vigente
    'default' => 'free',

    // Teste grátis do Pro, uma vez por workspace (0 desliga)
    'trial_days' => (int) env('PLANS_TRIAL_DAYS', 14),
    'trial_plan' => 'pro',

    // Contato alternativo para assinar (quando o Stripe não está configurado)
    'contact' => env('BILLING_CONTACT'),

    // Dias de tolerância depois do fim do período pago, enquanto o Stripe tenta a renovação
    'grace_days' => (int) env('PLANS_GRACE_DAYS', 3),

    // Estúdios próprios (ADR 0019): no Free, 1 por pessoa; os demais precisam de plano pago
    'free_owned_workspaces' => (int) env('PLANS_FREE_OWNED_WORKSPACES', 1),
    // Teto geral de estúdios próprios por pessoa (proteção contra abuso)
    'max_owned_workspaces' => (int) env('PLANS_MAX_OWNED_WORKSPACES', 20),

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
            // Preço recorrente no Stripe (price_...); criado por php artisan billing:stripe-setup
            'stripe_price' => env('STRIPE_PRICE_PRO'),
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
            'stripe_price' => env('STRIPE_PRICE_STUDIO'),
            'available' => true,
            'limits' => [
                'active_commissions' => null,
                'clients' => null,
                'storage_mb' => (int) env('PLANS_STUDIO_STORAGE_MB', 51200),
                'portfolio_items' => null,
                'members' => 5,
            ],
            'features' => ['client_portal', 'finance_annual', 'portfolio_custom', 'team'],
        ],
    ],
];
