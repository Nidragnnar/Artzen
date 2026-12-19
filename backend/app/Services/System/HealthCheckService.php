<?php

namespace App\Services\System;

use Closure;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Verifica se os serviços de que a aplicação depende estão respondendo.
 */
class HealthCheckService
{
    /**
     * @return array{status: string, services: array<string, array{status: string, latency_ms: int|null}>}
     */
    public function run(): array
    {
        $services = [
            'database' => $this->measure('database', fn () => DB::select('select 1')),
            'redis' => $this->measure('redis', fn () => Redis::connection()->ping()),
            'storage' => $this->measure('storage', fn () => $this->checkStorage()),
        ];

        $allOk = collect($services)->every(fn (array $s) => $s['status'] === 'ok');

        return [
            'status' => $allOk ? 'ok' : 'degraded',
            'services' => $services,
        ];
    }

    /**
     * @return array{status: string, latency_ms: int|null}
     */
    private function measure(string $name, Closure $check): array
    {
        $start = hrtime(true);

        try {
            $check();
        } catch (Throwable $e) {
            // Detalhe só no log: a resposta pública não expõe a causa
            Log::warning("Health check falhou: {$name}", ['error' => $e->getMessage()]);

            return ['status' => 'error', 'latency_ms' => null];
        }

        return ['status' => 'ok', 'latency_ms' => (int) round((hrtime(true) - $start) / 1_000_000)];
    }

    private function checkStorage(): void
    {
        $disk = Storage::disk();

        // S3: confirma que o bucket existe e está acessível
        if ($disk instanceof AwsS3V3Adapter) {
            $disk->getClient()->headBucket(['Bucket' => $disk->getConfig()['bucket']]);

            return;
        }

        $disk->directoryExists('/');
    }
}
