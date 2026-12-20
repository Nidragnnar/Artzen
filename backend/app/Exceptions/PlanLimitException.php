<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Ação bloqueada pelo plano: limite atingido (limit) ou recurso de outro plano (feature).
 * Vira 403 com code plan_limit/plan_feature no ApiExceptionRenderer.
 */
class PlanLimitException extends RuntimeException
{
    public function __construct(
        public readonly string $kind,
        public readonly string $key,
        public readonly ?int $limit = null,
    ) {
        parent::__construct($kind === 'limit'
            ? __("plans.limit.$key", ['limit' => $limit])
            : __("plans.feature.$key"));
    }

    public static function limit(string $key, int $limit): self
    {
        return new self('limit', $key, $limit);
    }

    public static function feature(string $feature): self
    {
        return new self('feature', $feature);
    }
}
