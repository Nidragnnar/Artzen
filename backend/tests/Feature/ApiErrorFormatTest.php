<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Route;

// Rotas temporárias só para exercitar o tratamento central de erros
beforeEach(function () {
    Route::prefix('api/v1/_teste')->middleware('api')->group(function () {
        Route::post('/validacao', fn () => request()->validate(['nome' => ['required', 'string']]));
        Route::get('/nao-autenticado', fn () => throw new AuthenticationException);
        Route::get('/proibido', fn () => throw new AuthorizationException);
        Route::get('/falha', fn () => throw new RuntimeException('detalhe interno secreto'));
    });
});

it('devolve 404 padronizado para rota inexistente', function () {
    $this->getJson('/api/v1/nao-existe')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Recurso não encontrado.', 'code' => 'not_found']);
});

it('devolve 422 com os erros de cada campo', function () {
    $this->postJson('/api/v1/_teste/validacao', [])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'validation_failed')
        ->assertJsonPath('message', 'Os dados enviados são inválidos.')
        ->assertJsonStructure(['errors' => ['nome']]);
});

it('devolve 401 para quem não está autenticado', function () {
    $this->getJson('/api/v1/_teste/nao-autenticado')
        ->assertUnauthorized()
        ->assertJsonPath('code', 'unauthenticated');
});

it('devolve 403 para ação não permitida', function () {
    $this->getJson('/api/v1/_teste/proibido')
        ->assertForbidden()
        ->assertJsonPath('code', 'forbidden');
});

it('devolve 405 para método errado', function () {
    $this->postJson('/api/v1/health')
        ->assertStatus(405)
        ->assertJsonPath('code', 'method_not_allowed');
});

it('devolve 500 padronizado sem expor a mensagem da exceção', function () {
    $response = $this->getJson('/api/v1/_teste/falha');

    $response->assertStatus(500)
        ->assertExactJson(['message' => 'Erro interno. Tente novamente em instantes.', 'code' => 'server_error']);
    expect($response->getContent())->not->toContain('detalhe interno secreto');
});
