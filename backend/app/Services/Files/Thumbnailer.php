<?php

namespace App\Services\Files;

use App\Models\StoredFile;
use Illuminate\Support\Facades\Storage;

/**
 * Miniatura WebP para listas e galerias (ADR 0019). O original nunca é alterado.
 * Só para imagens grandes: pixel art pequena já é leve e ficaria borrada ao reduzir.
 */
class Thumbnailer
{
    // Lado maior da miniatura (cartões de ~320 px em telas 2x)
    public const SIZE = 640;

    // Abaixo disso o original já serve de miniatura
    private const MIN_BYTES = 200 * 1024;

    // Proteção contra imagens gigantes (memória do GD: ~4 bytes por pixel)
    private const MAX_PIXELS = 40_000_000;

    public function wanted(StoredFile $file): bool
    {
        // GIF fica de fora para não perder a animação
        if (! in_array($file->mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            return false;
        }
        $w = (int) $file->width;
        $h = (int) $file->height;

        return $w > 0 && $h > 0
            && $w * $h <= self::MAX_PIXELS
            && max($w, $h) > self::SIZE
            && $file->size_bytes >= self::MIN_BYTES;
    }

    /**
     * Gera e guarda a miniatura. Devolve false quando não se aplica ou o GD não leu a imagem.
     */
    public function make(StoredFile $file): bool
    {
        if (! $this->wanted($file)) {
            return false;
        }

        $disk = Storage::disk($file->disk);
        $source = @imagecreatefromstring((string) $disk->get($file->path));
        if ($source === false) {
            return false;
        }

        $w = imagesx($source);
        $h = imagesy($source);
        $scale = self::SIZE / max($w, $h);
        $tw = max(1, (int) round($w * $scale));
        $th = max(1, (int) round($h * $scale));

        $thumb = imagecreatetruecolor($tw, $th);
        // Mantém transparência (PNG e WebP)
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        imagefill($thumb, 0, 0, (int) imagecolorallocatealpha($thumb, 0, 0, 0, 127));
        imagecopyresampled($thumb, $source, 0, 0, 0, 0, $tw, $th, $w, $h);

        ob_start();
        imagewebp($thumb, null, 82);
        $bytes = (string) ob_get_clean();

        $path = preg_replace('/\.[^.\/]+$/', '', $file->path).'.thumb.webp';
        $disk->put($path, $bytes);
        $file->forceFill(['thumb_path' => $path])->saveQuietly();

        return true;
    }
}
