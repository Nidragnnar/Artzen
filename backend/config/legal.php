<?php

// Termos de uso e política de privacidade (ADR 0017).
// Os textos são rascunho até revisão jurídica: LEGAL_DRAFT=false só depois dela.
return [
    // Muda quando o texto muda; o aceite no cadastro guarda esta versão
    'version' => env('LEGAL_VERSION', '2026-12-21'),
    'draft' => (bool) env('LEGAL_DRAFT', true),
    // Quem responde pelo Artzen (controlador dos dados da conta)
    'name' => env('LEGAL_NAME'),
    'document' => env('LEGAL_DOCUMENT'),
    'contact' => env('LEGAL_CONTACT', env('BILLING_CONTACT')),
    // Cidade/UF do foro
    'forum' => env('LEGAL_FORUM'),
];
