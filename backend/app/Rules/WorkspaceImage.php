<?php

namespace App\Rules;

use App\Models\StoredFile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Arquivo da biblioteca do workspace ativo que o navegador consegue mostrar (PNG, JPG, GIF, WEBP).
 */
class WorkspaceImage implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $ok = is_string($value) && StoredFile::query()
            ->whereKey($value)
            ->whereIn('mime', StoredFile::PREVIEWABLE)
            ->exists();

        if (! $ok) {
            $fail(__('Escolha uma imagem PNG, JPG, GIF ou WEBP da biblioteca.'));
        }
    }
}
