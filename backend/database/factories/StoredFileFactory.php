<?php

namespace Database\Factories;

use App\Models\StoredFile;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Só metadados; testes que leem o conteúdo usam Storage::fake e enviam um arquivo de verdade.
 *
 * @extends Factory<StoredFile>
 */
class StoredFileFactory extends Factory
{
    protected $model = StoredFile::class;

    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'disk' => 's3',
            'path' => 'workspaces/x/files/'.Str::uuid7().'.png',
            'original_name' => fake()->word().'.png',
            'mime' => 'image/png',
            'extension' => 'png',
            'size_bytes' => 1234,
            'checksum_sha256' => str_repeat('a', 64),
        ];
    }
}
