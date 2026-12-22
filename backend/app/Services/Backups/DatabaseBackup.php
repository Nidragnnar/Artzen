<?php

namespace App\Services\Backups;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Cópia do banco com pg_dump (formato próprio do PostgreSQL, já comprimido) enviada ao disco "backups",
 * e restauração com pg_restore. ADR 0020.
 */
class DatabaseBackup
{
    /**
     * @return array{name: string, bytes: int}
     */
    public function create(): array
    {
        $name = 'artzen-'.now()->utc()->format('Y-m-d-His').'.dump';
        $tmp = $this->tmpPath($name);

        try {
            $this->pg('pg_dump', ['--format=custom', '--no-owner', '--no-acl', '-f', $tmp]);

            $bytes = (int) filesize($tmp);
            $stream = fopen($tmp, 'rb');
            if ($stream === false) {
                throw new RuntimeException('Não foi possível ler a cópia gerada.');
            }
            try {
                $this->disk()->writeStream($this->path($name), $stream);
            } finally {
                fclose($stream);
            }

            return ['name' => $name, 'bytes' => $bytes];
        } finally {
            @unlink($tmp);
        }
    }

    /**
     * Cópias guardadas, da mais nova para a mais antiga.
     *
     * @return Collection<int, array{name: string, bytes: int, at: Carbon}>
     */
    public function list(): Collection
    {
        $disk = $this->disk();

        return collect($disk->files((string) config('backups.folder')))
            ->filter(fn (string $p) => str_ends_with($p, '.dump'))
            ->map(fn (string $p) => [
                'name' => basename($p),
                'bytes' => $disk->size($p),
                'at' => Carbon::createFromTimestamp($disk->lastModified($p)),
            ])
            ->sortByDesc('at')
            ->values();
    }

    /** Apaga as cópias mais velhas que o prazo; devolve quantas saíram. A mais nova nunca sai. */
    public function prune(int $keepDays): int
    {
        $limit = now()->subDays($keepDays);
        $old = $this->list()->skip(1)->filter(fn (array $b) => $b['at']->lt($limit));
        foreach ($old as $b) {
            $this->disk()->delete($this->path($b['name']));
        }

        return $old->count();
    }

    /** Substitui o conteúdo atual do banco pelo da cópia. */
    public function restore(string $name): void
    {
        $this->restoreInto($name, null);
    }

    /**
     * Prova que a cópia mais recente volta: restaura num banco temporário, conta registros e apaga o banco.
     *
     * @return array{name: string, users: int, workspaces: int}
     */
    public function verifyLatest(): array
    {
        $latest = $this->list()->first();
        if ($latest === null) {
            throw new RuntimeException('Nenhuma cópia para testar.');
        }

        $temp = config('database.connections.'.config('database.default').'.database').'_teste_copia';
        $this->pg('dropdb', ['--if-exists', $temp], admin: true);
        $this->pg('createdb', [$temp], admin: true);

        try {
            $this->restoreInto($latest['name'], $temp);
            $counts = explode('|', trim($this->pg('psql', [
                '-tAc', 'select (select count(*) from users), (select count(*) from workspaces)',
            ], database: $temp)));
        } finally {
            $this->pg('dropdb', ['--if-exists', $temp], admin: true);
        }

        if (count($counts) !== 2 || ! ctype_digit($counts[0]) || ! ctype_digit($counts[1])) {
            throw new RuntimeException('A cópia restaurada não tem as tabelas esperadas.');
        }

        return ['name' => $latest['name'], 'users' => (int) $counts[0], 'workspaces' => (int) $counts[1]];
    }

    private function restoreInto(string $name, ?string $database): void
    {
        $name = basename($name);
        if (! $this->disk()->exists($this->path($name))) {
            throw new RuntimeException("Cópia [$name] não encontrada.");
        }

        $tmp = $this->tmpPath($name);
        try {
            $in = $this->disk()->readStream($this->path($name));
            $out = fopen($tmp, 'wb');
            if ($in === null || $out === false) {
                throw new RuntimeException('Não foi possível baixar a cópia.');
            }
            stream_copy_to_stream($in, $out);
            fclose($in);
            fclose($out);

            $this->pg('pg_restore', ['--clean', '--if-exists', '--no-owner', '--no-acl', '--single-transaction', $tmp], database: $database);
        } finally {
            @unlink($tmp);
        }
    }

    /**
     * Roda um programa do PostgreSQL com os dados da conexão; devolve a saída.
     * $admin: programas que não recebem -d (createdb/dropdb) se conectam ao banco "postgres".
     *
     * @param  list<string>  $args
     */
    private function pg(string $bin, array $args, ?string $database = null, bool $admin = false): string
    {
        $db = config('database.connections.'.config('database.default'));
        $target = $admin ? ['--maintenance-db=postgres'] : ['-d', $database ?? (string) $db['database']];

        $result = Process::timeout(1800)
            ->env(['PGPASSWORD' => (string) $db['password']])
            ->run([
                $bin,
                '-h', (string) $db['host'],
                '-p', (string) $db['port'],
                '-U', (string) $db['username'],
                ...$target,
                ...$args,
            ]);

        if ($result->failed()) {
            throw new RuntimeException("$bin falhou: ".trim($result->errorOutput() ?: $result->output()));
        }

        return $result->output();
    }

    private function disk(): Filesystem
    {
        return Storage::disk((string) config('backups.disk'));
    }

    private function path(string $name): string
    {
        return config('backups.folder').'/'.$name;
    }

    private function tmpPath(string $name): string
    {
        $dir = storage_path('app/tmp');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return $dir.'/'.$name;
    }
}
