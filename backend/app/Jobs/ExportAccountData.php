<?php

namespace App\Jobs;

use App\Mail\DataExportReadyMail;
use App\Models\DataExport;
use App\Services\Account\AccountExporter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

// Gera o ZIP de uma exportação e avisa por e-mail quando estiver pronto
class ExportAccountData implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 1800;

    public function __construct(public string $exportId) {}

    public function handle(AccountExporter $exporter): void
    {
        $export = DataExport::query()->with('user')->find($this->exportId);
        // Conta excluída enquanto esperava na fila: não há o que exportar
        if ($export === null || $export->status !== 'pending') {
            return;
        }

        $zip = $exporter->build($export->user);
        try {
            $disk = (string) config('account.exports.disk');
            $path = "exports/{$export->user_id}/{$export->id}.zip";
            $stream = fopen($zip, 'rb');
            Storage::disk($disk)->writeStream($path, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }

            $export->forceFill([
                'status' => 'ready',
                'disk' => $disk,
                'path' => $path,
                'size_bytes' => filesize($zip) ?: 0,
                'completed_at' => now(),
                'expires_at' => now()->addDays((int) config('account.exports.days')),
            ])->save();
        } finally {
            File::delete($zip);
        }

        try {
            Mail::to($export->user->email)->send(new DataExportReadyMail($export, rtrim((string) config('app.url'), '/').'/settings/privacy'));
        } catch (Throwable $e) {
            Log::warning('Falha ao avisar exportação pronta', ['exportacao' => $export->id, 'erro' => $e->getMessage()]);
        }
    }

    public function failed(?Throwable $e): void
    {
        DataExport::query()->whereKey($this->exportId)->where('status', 'pending')->update(['status' => 'failed', 'updated_at' => now()]);
        Log::error('Falha ao gerar exportação de dados', ['exportacao' => $this->exportId, 'erro' => $e?->getMessage()]);
    }
}
