<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\System\HealthCheckService;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    /**
     * Estado dos serviços da aplicação.
     *
     * Responde 200 quando todos operam e 503 quando algum falha (o corpo traz o relatório nos dois casos).
     *
     * @unauthenticated
     */
    public function __invoke(HealthCheckService $health): JsonResponse
    {
        $report = $health->run();

        return response()->json([
            'data' => [
                'status' => $report['status'],
                'app' => [
                    'name' => config('app.name'),
                    'version' => config('app.version'),
                    'environment' => app()->environment(),
                ],
                'checked_at' => now()->toIso8601ZuluString(),
                'services' => $report['services'],
            ],
        ], $report['status'] === 'ok' ? 200 : 503);
    }
}
