<?php

// Biblioteca de arquivos (ADR 0009). Limites por plano entram na Fase 5.
return [
    // Disco do Laravel onde o conteúdo fica (bucket privado)
    'disk' => env('FILES_DISK', 's3'),

    'max_upload_mb' => (int) env('FILES_MAX_UPLOAD_MB', 50),

    // Validade dos links de visualização e download (minutos)
    'link_minutes' => (int) env('FILES_LINK_MINUTES', 30),

    // Extensões aceitas: tipo gravado + assinatura binária esperada no início do arquivo.
    // O tipo enviado pelo navegador é ignorado; vale o conteúdo real.
    'types' => [
        'png' => ['mime' => 'image/png', 'signatures' => ["\x89PNG\r\n\x1a\n"]],
        'jpg' => ['mime' => 'image/jpeg', 'signatures' => ["\xFF\xD8\xFF"]],
        'jpeg' => ['mime' => 'image/jpeg', 'signatures' => ["\xFF\xD8\xFF"]],
        'gif' => ['mime' => 'image/gif', 'signatures' => ['GIF87a', 'GIF89a']],
        'webp' => ['mime' => 'image/webp', 'signatures' => ['RIFF']],
        'psd' => ['mime' => 'image/vnd.adobe.photoshop', 'signatures' => ['8BPS']],
        'zip' => ['mime' => 'application/zip', 'signatures' => ["PK\x03\x04", "PK\x05\x06"]],
        'pdf' => ['mime' => 'application/pdf', 'signatures' => ['%PDF-']],
        // Aseprite: número mágico 0xA5E0 nos bytes 4 e 5
        'aseprite' => ['mime' => 'application/x-aseprite', 'signatures' => [], 'offset_signature' => [4, "\xE0\xA5"]],
        'ase' => ['mime' => 'application/x-aseprite', 'signatures' => [], 'offset_signature' => [4, "\xE0\xA5"]],
    ],
];
