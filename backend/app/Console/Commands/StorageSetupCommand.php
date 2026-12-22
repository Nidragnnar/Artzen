<?php

namespace App\Console\Commands;

use Aws\S3\Exception\S3Exception;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Support\Facades\Storage;
use Throwable;

#[Signature('artzen:storage-setup')]
#[Description('Cria o bucket privado de arquivos, se ainda não existir')]
class StorageSetupCommand extends Command
{
    public function handle(): int
    {
        // Falha aqui só avisa: o app sobe mesmo com o S3 fora do ar ou mal configurado,
        // e o /health mostra o armazenamento com erro (ADR 0020)
        $this->ensureBucket('s3');
        if (config('backups.enabled')) {
            $this->ensureBucket('backups');
        }

        return self::SUCCESS;
    }

    private function ensureBucket(string $name): void
    {
        $disk = $name === 's3' ? Storage::disk() : Storage::disk($name);

        if (! $disk instanceof AwsS3V3Adapter) {
            $this->components->info("Disco [$name] não é S3; nada a preparar.");

            return;
        }

        $client = $disk->getClient();
        $bucket = $disk->getConfig()['bucket'];

        try {
            $client->headBucket(['Bucket' => $bucket]);
            $this->components->info("Bucket [{$bucket}] já existe.");

            return;
        } catch (S3Exception $e) {
            // Sem permissão para conferir (ex.: chave restrita a objetos): só avisa
            if ($e->getStatusCode() !== 404) {
                $this->components->warn("Bucket [{$bucket}] não pôde ser conferido: ".($e->getAwsErrorMessage() ?? $e->getMessage()));

                return;
            }
        } catch (Throwable $e) {
            $this->components->warn("Armazenamento [{$name}] indisponível: ".strtok($e->getMessage(), "\n"));

            return;
        }

        try {
            // Bucket novo nasce privado (sem ACL pública)
            $client->createBucket(['Bucket' => $bucket]);
            $this->components->info("Bucket [{$bucket}] criado.");
        } catch (Throwable) {
            $this->components->warn("Bucket [{$bucket}] não existe e não pôde ser criado: crie-o no painel do provedor.");
        }
    }
}
