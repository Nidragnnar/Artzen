<?php

use App\Enums\CommissionStatus;
use App\Models\Client;
use App\Models\Commission;
use App\Models\Task;
use App\Models\Transaction;

it('calcula os indicadores só com dados do workspace ativo', function () {
    [$ana, $wsAna] = artista('Ana');
    [, $wsBruno] = artista('Bruno');

    Commission::factory()->for($wsAna)->create(['status' => CommissionStatus::Inquiry]);
    Commission::factory()->for($wsAna)->create(['status' => CommissionStatus::InProgress, 'due_date' => '2020-01-01']);
    Commission::factory()->for($wsAna)->create(['status' => CommissionStatus::Delivered]);
    Task::factory()->for($wsAna)->create(['column' => 'todo', 'due_date' => '2020-01-01']);
    // Dados de outro workspace não entram na conta
    Commission::factory()->count(3)->for($wsBruno)->create();
    Client::factory()->count(2)->for($wsBruno)->create();

    $this->actingAs($ana)
        ->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonPath('data.active_commissions', 2)
        ->assertJsonPath('data.new_inquiries', 1)
        ->assertJsonPath('data.overdue_commissions', 1)
        ->assertJsonPath('data.overdue_tasks', 1)
        ->assertJsonPath('data.clients_count', 3)
        ->assertJsonPath('data.status_counts.delivered', 1)
        ->assertJsonPath('data.status_counts.review', 0);
});

it('mostra receita do mês, valor a receber e os últimos 6 meses por moeda', function () {
    [$ana, $wsAna] = artista('Ana');
    [, $wsBruno] = artista('Bruno');
    $this->travelTo('2026-12-15 12:00:00');

    $comissao = Commission::factory()->for($wsAna)->create(['status' => CommissionStatus::InProgress, 'price_amount' => 50000]);
    Transaction::factory()->for($wsAna)->create(['commission_id' => $comissao->id, 'client_id' => $comissao->client_id, 'amount' => 20000, 'occurred_on' => '2026-12-02']);
    Transaction::factory()->for($wsAna)->create(['amount' => 3000, 'occurred_on' => '2026-10-20']);
    Transaction::factory()->for($wsAna)->create(['amount' => 900, 'currency' => 'USD', 'occurred_on' => '2026-12-03']);
    Transaction::factory()->for($wsBruno)->create(['amount' => 88888, 'occurred_on' => '2026-12-02']);

    $resposta = $this->actingAs($ana)->getJson('/api/v1/dashboard')->assertOk()
        ->assertJsonPath('data.finance_month.BRL.income_paid', 20000)
        ->assertJsonPath('data.finance_month.USD.income_paid', 900)
        ->assertJsonPath('data.receivable.BRL', 30000);

    $meses = collect($resposta->json('data.monthly'));
    expect($meses->pluck('month')->all())->toBe(['2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12'])
        ->and($meses->last()['income'])->toBe(['BRL' => 20000, 'USD' => 900])
        ->and($meses->last()['commissions_created'])->toBe(1)
        ->and($meses[3]['income'])->toBe(['BRL' => 3000]);
});
