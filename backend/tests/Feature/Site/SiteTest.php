<?php

it('mostra a página inicial com os planos da configuração', function () {
    config(['plans.plans.pro.price.amount' => 700, 'plans.plans.free.limits.clients' => 15]);

    $html = $this->get('/')->assertOk()->assertHeader('Content-Security-Policy')->getContent();

    expect($html)
        ->toContain('Criar conta grátis')
        ->toContain('US$ 7')
        ->toContain('Até 15 clientes')
        ->toContain('Links de acompanhamento para clientes')
        ->not->toContain('<script');
});

it('leva quem já está logado direto ao painel', function () {
    [$ana] = artista('Ana');

    $this->actingAs($ana, 'web')->get('/')->assertRedirect('/dashboard');
});

it('mostra o guia de ajuda público', function () {
    $this->get('/ajuda')->assertOk()->assertSee('Guia do Artzen')->assertSee('Planos e limites');
});
