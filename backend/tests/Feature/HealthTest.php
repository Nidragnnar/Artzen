<?php

use Illuminate\Support\Facades\DB;

it('responde 200 com todos os serviços operando', function () {
    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertJsonPath('data.status', 'ok')
        ->assertJsonPath('data.app.name', 'ArtistHub')
        ->assertJsonPath('data.services.database.status', 'ok')
        ->assertJsonPath('data.services.redis.status', 'ok')
        ->assertJsonPath('data.services.storage.status', 'ok')
        ->assertJsonStructure([
            'data' => [
                'status',
                'app' => ['name', 'version', 'environment'],
                'checked_at',
                'services' => ['database' => ['status', 'latency_ms']],
            ],
        ]);
});

it('responde 503 e marca o serviço que falhou', function () {
    // Aponta o banco para um host inexistente numa conexão separada,
    // sem derrubar a conexão que o RefreshDatabase usa
    config([
        'database.connections.pgsql_quebrado' => array_merge(
            config('database.connections.pgsql'),
            ['host' => 'host-inexistente.invalid'],
        ),
        'database.default' => 'pgsql_quebrado',
    ]);

    $response = $this->getJson('/api/v1/health');

    config(['database.default' => 'pgsql']);

    $response->assertStatus(503)
        ->assertJsonPath('data.status', 'degraded')
        ->assertJsonPath('data.services.database.status', 'error')
        ->assertJsonPath('data.services.database.latency_ms', null)
        ->assertJsonPath('data.services.redis.status', 'ok');
})->skip(fn () => DB::connection()->getDriverName() !== 'pgsql', 'requer PostgreSQL');

it('limita a frequência de consultas ao health', function () {
    for ($i = 0; $i < 30; $i++) {
        $this->getJson('/api/v1/health')->assertOk();
    }

    $this->getJson('/api/v1/health')
        ->assertStatus(429)
        ->assertJsonPath('code', 'too_many_requests');
});
