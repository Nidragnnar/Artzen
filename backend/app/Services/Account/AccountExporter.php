<?php

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Monta o ZIP com os dados da conta (LGPD, portabilidade).
 *
 * Estúdios de que a pessoa é dona: todos os dados e arquivos, inclusive itens na lixeira.
 * Estúdios em que só participa: o vínculo e o histórico das ações dela (os dados são do dono).
 */
class AccountExporter
{
    // Tabelas de cada estúdio no ZIP: nome do arquivo => tabela
    private const TABLES = [
        'clientes' => 'clients',
        'comissoes' => 'commissions',
        'atualizacoes_de_comissao' => 'commission_updates',
        'tarefas' => 'tasks',
        'subtarefas' => 'task_subtasks',
        'transacoes' => 'transactions',
        'arquivos' => 'files',
        'etiquetas' => 'tags',
        'etiquetas_aplicadas' => 'taggables',
        'portfolio_perfil' => 'portfolio_profiles',
        'portfolio_trabalhos' => 'portfolio_items',
        'portfolio_imagens' => 'portfolio_item_files',
        'links_de_acompanhamento' => 'commission_share_links',
        'historico' => 'activity_logs',
        'assinaturas' => 'subscriptions',
        'convites_da_equipe' => 'workspace_invitations',
    ];

    // Segredos que não saem no ZIP (só o hash é guardado, mas nem ele interessa ao titular)
    private const HIDDEN = ['token_hash'];

    /**
     * Gera o ZIP num arquivo temporário e devolve o caminho local.
     */
    public function build(User $user): string
    {
        $dir = storage_path('app/tmp/export-'.Str::uuid7());
        File::ensureDirectoryExists($dir);
        $zipPath = $dir.'.zip';

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Não foi possível criar o ZIP da exportação.');
        }

        try {
            $owned = DB::table('workspaces')->where('owner_id', $user->id)->orderBy('created_at')->get();
            $memberships = DB::table('workspace_members')
                ->join('workspaces', 'workspaces.id', '=', 'workspace_members.workspace_id')
                ->where('workspace_members.user_id', $user->id)
                ->orderBy('workspace_members.created_at')
                ->get(['workspaces.id as workspace_id', 'workspaces.name as workspace', 'workspace_members.role', 'workspace_members.permissions', 'workspace_members.created_at as joined_at']);

            $others = $memberships->pluck('workspace_id')->diff($owned->pluck('id'))->values();

            $zip->addFromString('LEIA-ME.txt', $this->readme());
            $zip->addFromString('conta.json', $this->json([
                'gerado_em' => now()->toIso8601String(),
                'usuario' => [
                    'id' => $user->id,
                    'nome' => $user->name,
                    'email' => $user->email,
                    'email_verificado_em' => $user->email_verified_at === null ? null : Carbon::parse($user->email_verified_at)->toIso8601String(),
                    'criado_em' => $user->created_at?->toIso8601String(),
                    // Aceite dos termos e da política no cadastro (ADR 0017)
                    'termos_aceitos_em' => $user->terms_accepted_at?->toIso8601String(),
                    'versao_dos_termos' => $user->terms_version,
                ],
                'estudios' => $memberships->map(fn ($m) => [...(array) $m, 'permissions' => $this->decode($m->permissions)])->all(),
                // Nos estúdios de outras pessoas: o que você fez lá
                'acoes_em_estudios_de_outras_pessoas' => $others->isEmpty() ? [] : $this->rows(
                    DB::table('activity_logs')->whereIn('workspace_id', $others)->where('actor_id', $user->id)->orderBy('created_at'),
                ),
                'exportacoes' => $this->rows(DB::table('data_exports')->where('user_id', $user->id)->select(['id', 'status', 'created_at', 'completed_at'])->orderBy('created_at')),
            ]));

            $used = [];
            foreach ($owned as $workspace) {
                $base = $this->folder((string) $workspace->slug, $used);
                $this->addWorkspace($zip, $workspace, $base, $dir);
            }

            if (! $zip->close()) {
                throw new RuntimeException('Não foi possível gravar o ZIP da exportação.');
            }
        } catch (Throwable $e) {
            @$zip->close();
            File::delete($zipPath);
            throw $e;
        } finally {
            // Cópias locais dos arquivos: o ZipArchive só lê no close()
            File::deleteDirectory($dir);
        }

        return $zipPath;
    }

    private function addWorkspace(ZipArchive $zip, object $workspace, string $base, string $tmp): void
    {
        $zip->addFromString("$base/estudio.json", $this->json([
            ...(array) $workspace,
            'equipe' => $this->rows(
                DB::table('workspace_members')
                    ->join('users', 'users.id', '=', 'workspace_members.user_id')
                    ->where('workspace_members.workspace_id', $workspace->id)
                    ->select(['users.name', 'users.email', 'workspace_members.role', 'workspace_members.permissions', 'workspace_members.created_at']),
            ),
        ]));

        foreach (self::TABLES as $name => $table) {
            $query = DB::table($table)->where('workspace_id', $workspace->id);
            $order = match ($table) {
                'taggables' => 'tag_id',
                'portfolio_item_files' => 'portfolio_item_id',
                default => 'created_at',
            };
            $zip->addFromString("$base/$name.json", $this->json($this->rows($query->orderBy($order))));
        }

        // Arquivos enviados (originais), inclusive os que estão na lixeira
        $files = DB::table('files')->where('workspace_id', $workspace->id)->orderBy('created_at')->get(['id', 'disk', 'path', 'original_name']);
        foreach ($files as $file) {
            $local = "$tmp/{$file->id}";
            try {
                $stream = Storage::disk($file->disk)->readStream($file->path);
                if ($stream === null) {
                    continue;
                }
                $out = fopen($local, 'wb');
                stream_copy_to_stream($stream, $out);
                fclose($out);
                fclose($stream);
            } catch (Throwable $e) {
                Log::warning('Arquivo ausente na exportação', ['arquivo' => $file->id, 'erro' => $e->getMessage()]);

                continue;
            }

            $entry = "$base/arquivos/{$file->id}_".$this->safeName((string) $file->original_name);
            $zip->addFile($local, $entry);
            // Imagens e ZIPs já vêm comprimidos: guardar sem recomprimir é mais rápido
            $zip->setCompressionName($entry, ZipArchive::CM_STORE);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        return $query->get()->map(function ($row) {
            $data = array_diff_key((array) $row, array_flip(self::HIDDEN));
            foreach ($data as $key => $value) {
                // Colunas JSON do Postgres chegam como texto
                if (is_string($value) && in_array($key, ['permissions', 'properties', 'references', 'social_links'], true)) {
                    $data[$key] = $this->decode($value);
                }
            }

            return $data;
        })->values()->all();
    }

    private function decode(mixed $value): mixed
    {
        return is_string($value) ? json_decode($value, true) : $value;
    }

    private function json(mixed $data): string
    {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<string, true>  $used
     */
    private function folder(string $slug, array &$used): string
    {
        $name = 'estudios/'.($this->safeName($slug) ?: 'estudio');
        $final = $name;
        for ($i = 2; isset($used[$final]); $i++) {
            $final = "$name-$i";
        }
        $used[$final] = true;

        return $final;
    }

    // Nome seguro dentro do ZIP (sem pastas nem caracteres de controle)
    private function safeName(string $name): string
    {
        $name = preg_replace('/[\x00-\x1F\x7F\/\\\\:*?"<>|]+/u', '_', $name) ?? '';

        return Str::limit(trim($name, ' .'), 150, '');
    }

    private function readme(): string
    {
        return <<<'TXT'
        Exportação dos seus dados no Artzen
        ===================================

        conta.json
          Seus dados de cadastro, os estúdios de que você participa (com papel e permissões),
          o que você fez em estúdios de outras pessoas e as exportações já pedidas.

        estudios/<nome>/
          Um por estúdio de que você é dono. Cada tabela vem num arquivo JSON
          (clientes, comissões, tarefas, transações, portfólio, histórico...).
          Itens apagados que ainda estão na lixeira aparecem com "deleted_at" preenchido.
          Valores em dinheiro estão em centavos ("amount", "price_amount"), com a moeda ao lado.

        estudios/<nome>/arquivos/
          Os arquivos originais que você enviou, com o ID do arquivo no começo do nome.

        Os tokens dos links de acompanhamento e dos convites não são exportados:
        o Artzen só guarda uma versão embaralhada deles.
        TXT;
    }
}
