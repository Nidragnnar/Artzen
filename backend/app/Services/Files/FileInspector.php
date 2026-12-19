<?php

namespace App\Services\Files;

use Illuminate\Http\UploadedFile;

/**
 * Confere se o conteúdo do arquivo bate com a extensão (assinatura binária / "magic bytes").
 * Um .png que na verdade é um executável é recusado, seja qual for o tipo que o navegador informou.
 */
class FileInspector
{
    /**
     * @return array{extension: string, mime: string, width: ?int, height: ?int}|null null = não aceito
     */
    public function inspect(UploadedFile $file): ?array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        /** @var array<string, array{mime: string, signatures: list<string>, offset_signature?: array{0: int, 1: string}}> $types */
        $types = config('files.types');
        $type = $types[$extension] ?? null;
        if ($type === null) {
            return null;
        }

        $head = (string) file_get_contents($file->getRealPath(), false, null, 0, 16);
        if (! $this->matches($head, $type)) {
            return null;
        }

        // WEBP: além de RIFF, a marca WEBP nos bytes 8 a 11
        if ($extension === 'webp' && substr($head, 8, 4) !== 'WEBP') {
            return null;
        }

        [$width, $height] = $this->dimensions($file, $type['mime']);

        return ['extension' => $extension === 'jpeg' ? 'jpg' : $extension, 'mime' => $type['mime'], 'width' => $width, 'height' => $height];
    }

    /**
     * @param  array{signatures: list<string>, offset_signature?: array{0: int, 1: string}}  $type
     */
    private function matches(string $head, array $type): bool
    {
        if (isset($type['offset_signature'])) {
            [$offset, $bytes] = $type['offset_signature'];

            return substr($head, $offset, strlen($bytes)) === $bytes;
        }

        foreach ($type['signatures'] as $signature) {
            if (str_starts_with($head, $signature)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{0: ?int, 1: ?int}
     */
    private function dimensions(UploadedFile $file, string $mime): array
    {
        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true)) {
            return [null, null];
        }
        $size = @getimagesize($file->getRealPath());

        return $size === false ? [null, null] : [$size[0], $size[1]];
    }
}
