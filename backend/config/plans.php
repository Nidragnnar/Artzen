<?php

// Planos comerciais. Limites e cobrança entram na Fase 5;
// por enquanto todo workspace está no plano padrão.
return [
    'default' => env('PLANS_DEFAULT', 'free'),

    'names' => [
        'free' => 'Free',
        'pro' => 'Pro',
        'studio' => 'Studio',
    ],
];
