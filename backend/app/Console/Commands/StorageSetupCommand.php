<?php

namespace App\Console\Commands;

use Aws\S3\Exception\S3Exception;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Support\Facades\Storage;

#[Signature('artisthub:storage-setup')]
#[Description('Cria o bucket privado de arquivos, se ainda não existir')]
class StorageSetupCommand extends Command
{
    public function handle(): int
    {
        $disk = Storage::disk();

        if (! $disk instanceof AwsS3V3Adapter) {
            $this->components->info('Disco padrão não é S3; nada a preparar.');

            return self::SUCCESS;
        }

        $client = $disk->getClient();
        $bucket = $disk->getConfig()['bucket'];

        try {
            $client->headBucket(['Bucket' => $bucket]);
            $this->components->info("Bucket [{$bucket}] já existe.");
        } catch (S3Exception $e) {
            if ($e->getStatusCode() !== 404) {
                throw $e;
            }
            // Bucket novo nasce privado (sem ACL pública)
            $client->createBucket(['Bucket' => $bucket]);
            $this->components->info("Bucket [{$bucket}] criado.");
        }

        return self::SUCCESS;
    }
}
