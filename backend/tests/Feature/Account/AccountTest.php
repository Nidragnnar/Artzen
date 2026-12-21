<?php

use App\Mail\AccountDeletedMail;
use App\Mail\DataExportReadyMail;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Commission;
use App\Models\CommissionUpdate;
use App\Models\DataExport;
use App\Models\StoredFile;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Billing\StripeGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    Storage::fake('s3');
    Mail::fake();
    [$this->ana, $this->wsAna] = artista('Ana');
    $this->cliente = Client::factory()->for($this->wsAna)->create(['name' => 'Carla Cliente']);
    $this->comissao = Commission::factory()->for($this->wsAna)->create(['client_id' => $this->cliente->id, 'title' => 'Sprite do herói']);
    $this->task = Task::factory()->for($this->wsAna)->create(['commission_id' => $this->comissao->id]);
    $this->transacao = Transaction::factory()->for($this->wsAna)->create(['commission_id' => $this->comissao->id, 'client_id' => $this->cliente->id]);

    Storage::disk('s3')->put("workspaces/{$this->wsAna->id}/files/arte.png", 'conteudo-da-arte');
    $this->arquivo = StoredFile::factory()->for($this->wsAna)->create([
        'disk' => 's3',
        'path' => "workspaces/{$this->wsAna->id}/files/arte.png",
        'original_name' => 'arte final.png',
        'commission_id' => $this->comissao->id,
        'uploaded_by' => $this->ana->id,
    ]);

    // Gateway do Stripe falso: registra cancelamentos
    $this->gateway = new class extends StripeGateway
    {
        public array $canceled = [];

        public bool $fail = false;

        public function enabled(): bool
        {
            return true;
        }

        public function cancelSubscription(string $id): void
        {
            if ($this->fail) {
                throw new RuntimeException('Stripe fora do ar');
            }
            $this->canceled[] = $id;
        }
    };
    app()->instance(StripeGateway::class, $this->gateway);

    $this->actingAs($this->ana);
});

// Lê o ZIP gerado para a exportação
function zipDe(DataExport $export): ZipArchive
{
    $local = tempnam(sys_get_temp_dir(), 'zip');
    file_put_contents($local, Storage::disk($export->disk)->get($export->path));
    $zip = new ZipArchive;
    expect($zip->open($local))->toBeTrue();

    return $zip;
}

it('exporta os dados da conta e dos estúdios dela num ZIP e avisa por e-mail', function () {
    $this->postJson('/api/v1/account/exports')->assertStatus(202);

    $export = DataExport::where('user_id', $this->ana->id)->sole();
    expect($export->status)->toBe('ready')
        ->and($export->expires_at->isFuture())->toBeTrue()
        ->and($export->path)->toBe("exports/{$this->ana->id}/{$export->id}.zip");
    Mail::assertSent(DataExportReadyMail::class, fn ($m) => $m->hasTo($this->ana->email) && str_ends_with($m->url, '/settings/privacy'));

    $zip = zipDe($export);
    $conta = json_decode($zip->getFromName('conta.json'), true);
    expect($conta['usuario']['email'])->toBe($this->ana->email)
        ->and($conta['estudios'][0]['role'])->toBe('owner');

    $base = 'estudios/'.$this->wsAna->slug;
    $clientes = json_decode($zip->getFromName("$base/clientes.json"), true);
    $comissoes = json_decode($zip->getFromName("$base/comissoes.json"), true);
    expect($clientes[0]['name'])->toBe('Carla Cliente')
        ->and($comissoes[0]['title'])->toBe('Sprite do herói')
        ->and(json_decode($zip->getFromName("$base/transacoes.json"), true))->toHaveCount(1)
        ->and($zip->getFromName("$base/arquivos/{$this->arquivo->id}_arte final.png"))->toBe('conteudo-da-arte')
        ->and($zip->getFromName('LEIA-ME.txt'))->toContain('conta.json');

    // A senha nunca sai no ZIP
    for ($i = 0; $i < $zip->numFiles; $i++) {
        expect($zip->getFromIndex($i))->not->toContain($this->ana->password);
    }
});

it('baixa o ZIP pronto e lista as exportações', function () {
    $this->postJson('/api/v1/account/exports')->assertStatus(202);
    $export = DataExport::sole();

    $this->getJson('/api/v1/account/exports')
        ->assertOk()
        ->assertJsonPath('data.0.status', 'ready')
        ->assertJsonMissingPath('data.0.path');

    $resposta = $this->get("/api/v1/account/exports/{$export->id}/download")->assertOk();
    expect($resposta->headers->get('content-disposition'))->toContain('artzen-dados-');
});

it('não deixa baixar exportação de outra pessoa nem vencida', function () {
    $this->postJson('/api/v1/account/exports')->assertStatus(202);
    $export = DataExport::sole();

    [$bruno] = artista('Bruno');
    $this->actingAs($bruno)->get("/api/v1/account/exports/{$export->id}/download")->assertNotFound();

    $export->forceFill(['expires_at' => now()->subMinute()])->save();
    $this->actingAs($this->ana)->get("/api/v1/account/exports/{$export->id}/download")->assertStatus(410);
    $this->getJson('/api/v1/account/exports')->assertJsonPath('data.0.status', 'expired');
});

it('não aceita outra exportação antes do intervalo', function () {
    $this->postJson('/api/v1/account/exports')->assertStatus(202);
    $this->postJson('/api/v1/account/exports')->assertUnprocessable()->assertJsonValidationErrors('export');

    $this->travel(61)->minutes();
    $this->postJson('/api/v1/account/exports')->assertStatus(202);
});

it('nos estúdios de outras pessoas exporta só o vínculo e as próprias ações', function () {
    [$bruno, $wsBruno] = artista('Bruno');
    naEquipe($wsBruno, $this->ana);
    Client::factory()->for($wsBruno)->create(['name' => 'Cliente secreto do Bruno']);
    ActivityLog::query()->forceCreate(['workspace_id' => $wsBruno->id, 'actor_id' => $this->ana->id, 'subject_type' => 'client', 'subject_id' => $this->cliente->id, 'event' => 'client.updated', 'properties' => '{}', 'created_at' => now()]);

    $this->postJson('/api/v1/account/exports')->assertStatus(202);
    $zip = zipDe(DataExport::sole());

    $conta = json_decode($zip->getFromName('conta.json'), true);
    expect($conta['estudios'])->toHaveCount(2)
        ->and($conta['acoes_em_estudios_de_outras_pessoas'])->toHaveCount(1)
        ->and($zip->locateName('estudios/'.$wsBruno->slug.'/clientes.json'))->toBeFalse();
    for ($i = 0; $i < $zip->numFiles; $i++) {
        expect($zip->getFromIndex($i))->not->toContain('Cliente secreto do Bruno');
    }
});

it('exclui a conta com a senha, apaga os estúdios dela e os arquivos', function () {
    planoPro($this->wsAna);
    CommissionUpdate::query()->forceCreate(['workspace_id' => $this->wsAna->id, 'commission_id' => $this->comissao->id, 'author_id' => $this->ana->id, 'type' => 'note', 'body' => 'nota']);
    $this->postJson('/api/v1/account/exports')->assertStatus(202);
    $zipPath = DataExport::sole()->path;

    $this->deleteJson('/api/v1/account', ['password' => 'password'])->assertNoContent();

    expect(User::find($this->ana->id))->toBeNull()
        ->and(Workspace::withTrashed()->find($this->wsAna->id))->toBeNull()
        ->and(DB::table('clients')->count())->toBe(0)
        ->and(DB::table('commissions')->count())->toBe(0)
        ->and(DB::table('transactions')->count())->toBe(0)
        ->and(DB::table('files')->count())->toBe(0)
        ->and(DB::table('data_exports')->count())->toBe(0);
    Storage::disk('s3')->assertMissing($this->arquivo->path);
    Storage::disk('s3')->assertMissing($zipPath);
    Mail::assertSent(AccountDeletedMail::class, fn ($m) => $m->hasTo($this->ana->email) && $m->workspaces === ['Estúdio Ana']);

    // A sessão acabou
    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
});

it('recusa a exclusão com a senha errada e não apaga nada', function () {
    $this->deleteJson('/api/v1/account', ['password' => 'errada'])
        ->assertUnprocessable()->assertJsonValidationErrors('password');

    expect(User::find($this->ana->id))->not->toBeNull()
        ->and(DB::table('commissions')->count())->toBe(1);
});

it('bloqueia a exclusão enquanto um estúdio da pessoa tiver outros integrantes', function () {
    [$bruno] = artista('Bruno');
    naEquipe($this->wsAna, $bruno);

    $this->getJson('/api/v1/account/deletion')
        ->assertOk()
        ->assertJsonPath('data.workspaces', ['Estúdio Ana'])
        ->assertJsonPath('data.blockers.0.name', 'Estúdio Ana')
        ->assertJsonPath('data.blockers.0.members', 1);

    $this->deleteJson('/api/v1/account', ['password' => 'password'])
        ->assertUnprocessable()->assertJsonValidationErrors('account');
    expect(User::find($this->ana->id))->not->toBeNull();
});

it('quem participa de outro estúdio sai dele, e o trabalho lá fica sem autor', function () {
    [$bruno, $wsBruno] = artista('Bruno');
    naEquipe($wsBruno, $this->ana);
    $clienteBruno = Client::factory()->for($wsBruno)->create();
    $comissaoBruno = Commission::factory()->for($wsBruno)->create(['client_id' => $clienteBruno->id]);
    $nota = CommissionUpdate::query()->forceCreate(['workspace_id' => $wsBruno->id, 'commission_id' => $comissaoBruno->id, 'author_id' => $this->ana->id, 'type' => 'note', 'body' => 'feito pela Ana']);

    $this->deleteJson('/api/v1/account', ['password' => 'password'])->assertNoContent();

    expect(Workspace::find($wsBruno->id))->not->toBeNull()
        ->and($wsBruno->members()->count())->toBe(1)
        ->and(CommissionUpdate::withoutGlobalScopes()->find($nota->id)->author_id)->toBeNull()
        ->and(Commission::withoutGlobalScopes()->find($comissaoBruno->id))->not->toBeNull();
});

it('cancela no Stripe a assinatura paga antes de excluir', function () {
    DB::table('subscriptions')->insert([
        'id' => (string) Str::uuid7(), 'workspace_id' => $this->wsAna->id, 'plan' => 'pro', 'status' => 'active',
        'provider' => 'stripe', 'provider_ref' => 'sub_123', 'price_amount' => 500, 'currency' => 'USD',
        'started_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('workspaces')->where('id', $this->wsAna->id)->update(['stripe_customer_id' => 'cus_123']);

    $this->deleteJson('/api/v1/account', ['password' => 'password'])->assertNoContent();

    expect($this->gateway->canceled)->toBe(['sub_123'])
        ->and(User::find($this->ana->id))->toBeNull();
});

it('não exclui se o Stripe não cancelar a assinatura', function () {
    DB::table('subscriptions')->insert([
        'id' => (string) Str::uuid7(), 'workspace_id' => $this->wsAna->id, 'plan' => 'pro', 'status' => 'active',
        'provider' => 'stripe', 'provider_ref' => 'sub_123', 'price_amount' => 500, 'currency' => 'USD',
        'started_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    $this->gateway->fail = true;

    $this->deleteJson('/api/v1/account', ['password' => 'password'])
        ->assertUnprocessable()->assertJsonValidationErrors('account');
    expect(User::find($this->ana->id))->not->toBeNull()
        ->and(DB::table('commissions')->count())->toBe(1);
});

it('apaga exportações vencidas com o comando agendado', function () {
    $this->postJson('/api/v1/account/exports')->assertStatus(202);
    $export = DataExport::sole();
    $export->forceFill(['expires_at' => now()->subHour()])->save();

    $this->artisan('account:prune-exports')->assertSuccessful();

    expect(DataExport::count())->toBe(0);
    Storage::disk('s3')->assertMissing($export->path);
});

it('exige login para exportar e excluir', function () {
    $this->app['auth']->forgetGuards();
    auth()->logout();
    $this->postJson('/api/v1/account/exports')->assertUnauthorized();
    $this->deleteJson('/api/v1/account', ['password' => 'password'])->assertUnauthorized();
});
