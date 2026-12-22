<?php

use App\Mail\BackupFailedMail;
use App\Services\Backups\DatabaseBackup;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

// Cópias do banco (ADR 0020): pg_dump/pg_restore simulados, bucket falso

// pg_dump "escreve" o arquivo indicado depois de -f
function fakePg(int $exit = 0): void
{
    Process::fake(function (PendingProcess $p) use ($exit) {
        $cmd = (array) $p->command;
        $i = array_search('-f', $cmd, true);
        if ($i !== false && $exit === 0) {
            file_put_contents($cmd[$i + 1], 'PGDMP-conteudo');
        }

        return Process::result(output: '', errorOutput: $exit ? 'conexão recusada' : '', exitCode: $exit);
    });
}

beforeEach(function () {
    Storage::fake('backups');
    config(['backups.keep_days' => 30, 'backups.alert_email' => null]);
});

it('faz a cópia com pg_dump, envia ao bucket e não deixa arquivo temporário', function () {
    fakePg();

    $this->artisan('artzen:backup')->assertSuccessful();

    $files = Storage::disk('backups')->files('banco');
    expect($files)->toHaveCount(1)
        ->and($files[0])->toMatch('#^banco/artzen-\d{4}-\d{2}-\d{2}-\d{6}\.dump$#')
        ->and(Storage::disk('backups')->get($files[0]))->toBe('PGDMP-conteudo')
        ->and(glob(storage_path('app/tmp/artzen-*.dump')))->toBe([]);

    $db = config('database.connections.pgsql');
    Process::assertRan(fn (PendingProcess $p) => $p->command[0] === 'pg_dump'
        && in_array('--format=custom', $p->command, true)
        && in_array($db['database'], $p->command, true)
        && $p->environment['PGPASSWORD'] === $db['password']);
});

it('apaga as cópias mais velhas que o prazo, mas nunca a mais nova', function () {
    fakePg();
    $disk = Storage::disk('backups');
    $disk->put('banco/artzen-velha.dump', 'x');
    touch($disk->path('banco/artzen-velha.dump'), now()->subDays(40)->getTimestamp());
    $disk->put('banco/artzen-recente.dump', 'x');
    touch($disk->path('banco/artzen-recente.dump'), now()->subDays(5)->getTimestamp());

    $this->artisan('artzen:backup')->expectsOutputToContain('Antigas removidas: 1')->assertSuccessful();
    expect($disk->exists('banco/artzen-velha.dump'))->toBeFalse()
        ->and($disk->exists('banco/artzen-recente.dump'))->toBeTrue();

    // Só sobrou cópia velha: ela fica (melhor uma antiga que nenhuma)
    $disk->deleteDirectory('banco');
    $disk->put('banco/artzen-unica.dump', 'x');
    touch($disk->path('banco/artzen-unica.dump'), now()->subDays(90)->getTimestamp());
    expect(app(DatabaseBackup::class)->prune(30))->toBe(0);
});

it('falha avisa por e-mail e não envia nada ao bucket', function () {
    fakePg(exit: 1);
    Mail::fake();
    config(['backups.alert_email' => 'servidor@artzen.teste']);

    $this->artisan('artzen:backup')->assertFailed();

    expect(Storage::disk('backups')->files('banco'))->toBe([]);
    Mail::assertSent(BackupFailedMail::class, fn ($m) => $m->hasTo('servidor@artzen.teste')
        && str_contains($m->reason, 'conexão recusada'));
});

it('restaura com pg_restore só depois de confirmar', function () {
    fakePg();
    Storage::disk('backups')->put('banco/artzen-2026-12-20-033000.dump', 'PGDMP');

    $this->artisan('artzen:restore', ['copia' => 'artzen-2026-12-20-033000.dump'])
        ->expectsConfirmation('Isso APAGA os dados atuais do banco e põe no lugar os da cópia artzen-2026-12-20-033000.dump. Continuar?', 'no')
        ->assertSuccessful();
    Process::assertNothingRan();

    $this->artisan('artzen:restore', ['copia' => 'artzen-2026-12-20-033000.dump', '--force' => true])->assertSuccessful();
    Process::assertRan(fn (PendingProcess $p) => $p->command[0] === 'pg_restore'
        && in_array('--clean', $p->command, true)
        && in_array('--single-transaction', $p->command, true));

    $this->artisan('artzen:restore', ['copia' => 'nao-existe.dump', '--force' => true])->assertFailed();
});

it('testa a cópia mais recente num banco temporário e apaga o banco no fim', function () {
    Process::fake(fn (PendingProcess $p) => Process::result(output: $p->command[0] === 'psql' ? "3|2\n" : ''));
    Storage::disk('backups')->put('banco/artzen-2026-12-20-033000.dump', 'PGDMP');

    $this->artisan('artzen:backup', ['--testar' => true])
        ->expectsOutputToContain('3 contas e 2 estúdios')
        ->assertSuccessful();

    $temp = config('database.connections.pgsql.database').'_teste_copia';
    Process::assertRan(fn (PendingProcess $p) => $p->command[0] === 'pg_restore' && in_array($temp, $p->command, true));
    // Nunca restaura no banco do app
    Process::assertDidntRun(fn (PendingProcess $p) => $p->command[0] === 'pg_restore'
        && in_array(config('database.connections.pgsql.database'), $p->command, true));
    Process::assertRanTimes(fn (PendingProcess $p) => $p->command[0] === 'dropdb', 2);
});

it('teste da cópia avisa quando não há cópia ou quando a restauração quebra', function () {
    Mail::fake();
    config(['backups.alert_email' => 'servidor@artzen.teste']);

    Process::fake();
    $this->artisan('artzen:backup', ['--testar' => true])->assertFailed();

    Storage::disk('backups')->put('banco/artzen-2026-12-20-033000.dump', 'PGDMP');
    Process::fake(fn (PendingProcess $p) => Process::result(errorOutput: 'arquivo corrompido', exitCode: $p->command[0] === 'pg_restore' ? 1 : 0));
    $this->artisan('artzen:backup', ['--testar' => true])->assertFailed();

    // Banco temporário apagado mesmo com a falha
    Process::assertRanTimes(fn (PendingProcess $p) => $p->command[0] === 'dropdb', 2);
    Mail::assertSent(BackupFailedMail::class, 2);
});
