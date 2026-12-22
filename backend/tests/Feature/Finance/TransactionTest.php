<?php

use App\Enums\CommissionStatus;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Commission;
use App\Models\Transaction;
use App\Models\User;

beforeEach(function () {
    [$this->ana, $this->wsAna] = artista('Ana');
    [$this->bruno, $this->wsBruno] = artista('Bruno');
    $this->cliente = Client::factory()->for($this->wsAna)->create(['name' => 'Carla']);
    $this->comissao = Commission::factory()->for($this->wsAna)->create([
        'client_id' => $this->cliente->id, 'price_amount' => 30000, 'currency' => 'BRL', 'status' => CommissionStatus::Accepted,
    ]);
    $this->actingAs($this->ana)->withHeader('X-Workspace-Id', $this->wsAna->id);
});

function pagamento(array $attrs = []): array
{
    return [
        'type' => 'income',
        'description' => 'Sinal',
        'amount' => 15000,
        'occurred_on' => '2026-12-10',
        'commission_id' => test()->comissao->id,
        ...$attrs,
    ];
}

it('registra pagamento parcial ligado à comissão, herdando cliente e moeda', function () {
    $this->postJson('/api/v1/transactions', pagamento())
        ->assertCreated()
        ->assertJsonPath('data.amount', ['amount' => 15000, 'currency' => 'BRL'])
        ->assertJsonPath('data.status', 'paid')
        ->assertJsonPath('data.client.name', 'Carla')
        ->assertJsonPath('data.commission.id', $this->comissao->id);

    $this->getJson("/api/v1/commissions/{$this->comissao->id}")
        ->assertJsonPath('data.payment', ['paid' => 15000, 'pending' => 0, 'remaining' => 15000, 'status' => 'partial'])
        // Pagamento não mexe no andamento
        ->assertJsonPath('data.status', 'accepted');

    expect(ActivityLog::where('event', 'transaction.created')->where('client_id', $this->cliente->id)->exists())->toBeTrue();
});

it('marca a comissão como paga quando o total recebido alcança o preço', function () {
    $this->postJson('/api/v1/transactions', pagamento())->assertCreated();
    $this->postJson('/api/v1/transactions', pagamento(['description' => 'Restante']))->assertCreated();
    // Pendente e cancelado não contam como recebido
    $this->postJson('/api/v1/transactions', pagamento(['amount' => 5000, 'status' => 'pending']))->assertCreated();
    $this->postJson('/api/v1/transactions', pagamento(['amount' => 9000, 'status' => 'cancelled']))->assertCreated();

    $this->getJson("/api/v1/commissions/{$this->comissao->id}")
        ->assertJsonPath('data.payment', ['paid' => 30000, 'pending' => 5000, 'remaining' => 0, 'status' => 'paid'])
        ->assertJsonPath('data.status', 'accepted');
});

it('recusa moeda ou cliente diferentes dos da comissão', function () {
    $outro = Client::factory()->for($this->wsAna)->create();

    $this->postJson('/api/v1/transactions', pagamento(['currency' => 'USD']))
        ->assertUnprocessable()->assertJsonValidationErrors('currency');
    $this->postJson('/api/v1/transactions', pagamento(['client_id' => $outro->id]))
        ->assertUnprocessable()->assertJsonValidationErrors('client_id');
});

it('valida valor positivo, tipo e data', function () {
    $this->postJson('/api/v1/transactions', ['type' => 'doação', 'amount' => 0, 'description' => '', 'occurred_on' => '10/12/2026'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['type', 'amount', 'description', 'occurred_on']);
});

it('registra despesa sem comissão na moeda padrão do workspace', function () {
    $this->wsAna->update(['default_currency' => 'USD']);

    $this->postJson('/api/v1/transactions', [
        'type' => 'expense', 'description' => 'Licença do Aseprite', 'amount' => 1999, 'occurred_on' => '2026-12-05', 'category' => 'Software',
    ])
        ->assertCreated()
        ->assertJsonPath('data.amount.currency', 'USD')
        ->assertJsonPath('data.commission', null);
});

it('não deixa mudar moeda ou cliente de comissão que já tem pagamento', function () {
    $this->postJson('/api/v1/transactions', pagamento())->assertCreated();

    $this->patchJson("/api/v1/commissions/{$this->comissao->id}", ['currency' => 'USD'])
        ->assertUnprocessable()->assertJsonValidationErrors('currency');
});

it('filtra o histórico por tipo, período e busca', function () {
    Transaction::factory()->for($this->wsAna)->create(['description' => 'Sprite', 'occurred_on' => '2026-11-03']);
    Transaction::factory()->for($this->wsAna)->expense()->create(['description' => 'Tablet', 'occurred_on' => '2026-12-03']);
    Transaction::factory()->for($this->wsAna)->create(['description' => 'Tileset', 'occurred_on' => '2026-12-04']);

    $this->getJson('/api/v1/transactions?type=income')->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/transactions?from=2026-12-01&to=2026-12-31')->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/transactions?q=tile')->assertJsonCount(1, 'data')->assertJsonPath('data.0.description', 'Tileset');
});

it('edita e exclui registrando no histórico', function () {
    $id = $this->postJson('/api/v1/transactions', pagamento())->json('data.id');

    $this->patchJson("/api/v1/transactions/$id", ['amount' => 20000])->assertOk()->assertJsonPath('data.amount.amount', 20000);
    $this->deleteJson("/api/v1/transactions/$id")->assertNoContent();

    $this->getJson("/api/v1/transactions/$id")->assertNotFound();
    expect(ActivityLog::where('subject_id', $id)->pluck('event')->all())
        ->toBe(['transaction.created', 'transaction.updated', 'transaction.deleted']);
});

it('relatório mensal e anual separados por moeda, sem somar BRL com USD', function () {
    $f = fn (array $a) => Transaction::factory()->for($this->wsAna)->create($a);
    $f(['amount' => 10000, 'occurred_on' => '2026-12-02']);
    $f(['amount' => 4000, 'occurred_on' => '2026-12-09', 'status' => 'pending']);
    $f(['amount' => 2500, 'occurred_on' => '2026-12-10', 'type' => 'expense']);
    $f(['amount' => 700, 'occurred_on' => '2026-12-11', 'currency' => 'USD']);
    $f(['amount' => 9999, 'occurred_on' => '2026-12-12', 'status' => 'cancelled']);
    $f(['amount' => 5000, 'occurred_on' => '2026-03-01']);
    // Dados de outro workspace não entram
    Transaction::factory()->for($this->wsBruno)->create(['amount' => 77777, 'occurred_on' => '2026-12-02']);

    $this->getJson('/api/v1/finance/report?period=month&year=2026&month=12')
        ->assertOk()
        ->assertJsonPath('data.summary.BRL', ['income_paid' => 10000, 'income_pending' => 4000, 'expense_paid' => 2500, 'expense_pending' => 0, 'profit' => 7500])
        ->assertJsonPath('data.summary.USD.income_paid', 700);

    planoPro($this->wsAna); // relatório anual é do Pro
    $ano = $this->getJson('/api/v1/finance/report?period=year&year=2026')->assertOk();
    expect($ano->json('data.summary.BRL.income_paid'))->toBe(15000)
        ->and($ano->json('data.months.2.totals.BRL.income'))->toBe(5000)
        ->and($ano->json('data.months.11.totals.BRL'))->toBe(['income' => 10000, 'expense' => 2500]);
});

it('calcula quanto falta receber das comissões fechadas', function () {
    $this->postJson('/api/v1/transactions', pagamento(['amount' => 10000]))->assertCreated();
    // Consulta ainda não conta como valor a receber
    Commission::factory()->for($this->wsAna)->create(['client_id' => $this->cliente->id, 'price_amount' => 99900]);

    $this->getJson('/api/v1/finance/report?period=month&year=2026&month=12')
        ->assertJsonPath('data.receivable.BRL', 20000);
});

describe('isolamento entre workspaces', function () {
    beforeEach(function () {
        $this->deBruno = Transaction::factory()->for($this->wsBruno)->create();
    });

    it('não lista nem abre transações de outro workspace', function () {
        $this->getJson('/api/v1/transactions')->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/transactions/{$this->deBruno->id}")->assertNotFound();
        $this->patchJson("/api/v1/transactions/{$this->deBruno->id}", ['amount' => 1])->assertNotFound();
        $this->deleteJson("/api/v1/transactions/{$this->deBruno->id}")->assertNotFound();
    });

    it('recusa comissão de outro workspace', function () {
        $comissaoBruno = Commission::factory()->for($this->wsBruno)->create();

        $this->postJson('/api/v1/transactions', pagamento(['commission_id' => $comissaoBruno->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('commission_id');
    });
});

it('exporta a planilha do mês só com os lançamentos do estúdio, pronta para o Excel', function () {
    $f = fn (array $a) => Transaction::factory()->for($this->wsAna)->create($a);
    $f(['description' => 'Sinal do sprite', 'amount' => 123456, 'occurred_on' => '2026-12-02', 'commission_id' => $this->comissao->id, 'client_id' => $this->cliente->id]);
    $f(['description' => 'Licença do Aseprite', 'amount' => 9990, 'occurred_on' => '2026-12-05', 'type' => 'expense', 'category' => 'Software']);
    // Texto que viraria fórmula no Excel sai protegido
    $f(['description' => '=HYPERLINK("http://mal")', 'amount' => 100, 'occurred_on' => '2026-12-06', 'status' => 'pending']);
    $f(['description' => 'Outro mês', 'amount' => 500, 'occurred_on' => '2026-11-30']);
    Transaction::factory()->for($this->wsBruno)->create(['description' => 'Do Bruno', 'occurred_on' => '2026-12-02']);

    $res = $this->get('/api/v1/finance/export?period=month&year=2026&month=12')->assertOk();
    expect($res->headers->get('Content-Type'))->toContain('text/csv')
        ->and($res->headers->get('Content-Disposition'))->toContain('artzen-lancamentos-2026-12.csv');

    $csv = $res->getContent();
    $linhas = explode("\n", trim(substr($csv, 3)));
    expect(substr($csv, 0, 3))->toBe("\xEF\xBB\xBF")
        ->and($linhas)->toHaveCount(4)
        ->and($linhas[0])->toBe('Data;Tipo;Descrição;Categoria;Situação;Moeda;Valor;Comissão;Cliente')
        ->and($linhas[1])->toBe('02/12/2026;Receita;"Sinal do sprite";;Pago;BRL;1234,56;"'.$this->comissao->title.'";Carla')
        ->and($linhas[2])->toContain(';Despesa;"Licença do Aseprite";Software;Pago;BRL;-99,90;;')
        ->and($linhas[3])->toContain('"\'=HYPERLINK(""http://mal"")"')
        ->and($csv)->not->toContain('Outro mês')
        ->and($csv)->not->toContain('Do Bruno');
});

it('planilha do ano é do Pro, e sem permissão do financeiro não exporta', function () {
    $this->get('/api/v1/finance/export?period=year&year=2026')->assertForbidden();
    planoPro($this->wsAna);
    $this->get('/api/v1/finance/export?period=year&year=2026')->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename="artzen-lancamentos-2026.csv"');

    // Integrante sem acesso ao financeiro
    $bia = User::factory()->create();
    naEquipe($this->wsAna, $bia, 'member', []);
    $this->actingAs($bia)->get('/api/v1/finance/export?period=month&year=2026&month=12')->assertForbidden();
});
