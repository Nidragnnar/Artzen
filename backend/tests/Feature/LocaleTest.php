<?php

// Mensagens da API no idioma da interface (ADR 0019)

it('responde em inglês com X-Locale en e em português por padrão', function () {
    [$ana, $ws] = artista('Ana');
    $this->actingAs($ana)->withHeader('X-Workspace-Id', $ws->id);

    $this->postJson('/api/v1/clients', [], ['X-Locale' => 'en'])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'The given data was invalid.')
        ->assertJsonPath('errors.name.0', fn (string $m) => str_contains($m, 'required'));

    $this->postJson('/api/v1/clients', [])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Os dados enviados são inválidos.')
        ->assertJsonPath('errors.name.0', fn (string $m) => str_contains($m, 'obrigatório'));

    // Mensagem própria do Artzen
    $this->postJson('/api/v1/workspaces', ['name' => 'Outro'], ['X-Locale' => 'en'])
        ->assertForbidden()
        ->assertJsonPath('message', __('plans.limit.workspaces', ['limit' => 1], 'en'));
});

it('idioma desconhecido fica no padrão', function () {
    $this->postJson('/api/v1/auth/login', [], ['X-Locale' => 'de'])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Os dados enviados são inválidos.');
});
