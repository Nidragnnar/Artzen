<?php

namespace App\Support;

// Termo de busca seguro para ILIKE: % e _ digitados pelo usuário são literais
final class Search
{
    public static function like(string $term): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($term)).'%';
    }
}
