<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Files\UpdateFile;
use App\Actions\Files\UploadFile;
use App\Http\Controllers\Controller;
use App\Http\Requests\Files\UpdateFileRequest;
use App\Http\Requests\Files\UploadFileRequest;
use App\Http\Resources\StoredFileResource;
use App\Models\StoredFile;
use App\Models\Tag;
use App\Models\User;
use App\Support\Search;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    /**
     * Biblioteca com busca, filtros (comissão, cliente, tipo, tag) e total ocupado.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', StoredFile::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'commission_id' => ['nullable', 'uuid'],
            'client_id' => ['nullable', 'uuid'],
            'kind' => ['nullable', Rule::in(['image', 'other'])],
            'tag' => ['nullable', 'string', 'max:40'],
            'sort' => ['nullable', Rule::in(['created_at', 'original_name', 'size_bytes'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $sort = $filters['sort'] ?? 'created_at';

        $files = StoredFile::query()
            ->with(['commission', 'client', 'tags', 'uploader'])
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where('original_name', 'ilike', Search::like($term)))
            ->when($filters['commission_id'] ?? null, fn (Builder $q, string $v) => $q->where('commission_id', $v))
            ->when($filters['client_id'] ?? null, fn (Builder $q, string $v) => $q->where('client_id', $v))
            ->when($filters['kind'] ?? null, fn (Builder $q, string $kind) => $kind === 'image'
                ? $q->whereIn('mime', StoredFile::PREVIEWABLE)
                : $q->whereNotIn('mime', StoredFile::PREVIEWABLE))
            ->when($filters['tag'] ?? null, fn (Builder $q, string $tag) => $q->whereHas('tags', fn (Builder $t) => $t->where('slug', Tag::slugFor($tag))))
            ->orderBy($sort, $filters['direction'] ?? ($sort === 'original_name' ? 'asc' : 'desc'))
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 24)
            ->withQueryString();

        return StoredFileResource::collection($files)->additional([
            'usage' => ['bytes' => (int) StoredFile::query()->sum('size_bytes'), 'files' => StoredFile::query()->count()],
            'limits' => ['max_upload_mb' => (int) config('files.max_upload_mb'), 'extensions' => array_keys(config('files.types'))],
        ])->response();
    }

    public function store(UploadFileRequest $request, UploadFile $upload): JsonResponse
    {
        Gate::authorize('create', StoredFile::class);

        /** @var UploadedFile $content */
        $content = $request->file('file');
        $file = $upload->handle($content, $request->safe()->except('file'));

        return (new StoredFileResource($file->load(['commission', 'client', 'tags', 'uploader'])))->response()->setStatusCode(201);
    }

    public function show(StoredFile $file): StoredFileResource
    {
        Gate::authorize('view', $file);

        return new StoredFileResource($file->load(['commission', 'client', 'tags', 'uploader']));
    }

    public function update(UpdateFileRequest $request, StoredFile $file, UpdateFile $update): StoredFileResource
    {
        Gate::authorize('update', $file);

        $update->handle($file, $request->validated());

        return new StoredFileResource($file->load(['commission', 'client', 'tags', 'uploader']));
    }

    public function destroy(StoredFile $file, UpdateFile $update): Response
    {
        Gate::authorize('delete', $file);

        $update->delete($file);

        return response()->noContent();
    }

    /**
     * Tags já usadas no workspace (sugestões do campo de tags).
     */
    public function tags(): JsonResponse
    {
        Gate::authorize('viewAny', StoredFile::class);

        return response()->json(['data' => Tag::query()->orderBy('name')->limit(200)->pluck('name')]);
    }

    /**
     * Conteúdo do arquivo por link assinado e temporário. Além da assinatura, exige sessão
     * de um integrante do workspace dono do arquivo (link vazado sozinho não abre nada).
     */
    public function content(Request $request, string $file): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $stored = StoredFile::query()->withoutGlobalScope('workspace')->findOrFail($file);
        abort_unless($user->workspaces()->whereKey($stored->workspace_id)->exists(), 404);

        $download = $request->boolean('download') || ! $stored->isImage();
        // Miniatura (ADR 0019): só na prévia, nunca no download
        $thumb = ! $download && $request->boolean('thumb') && $stored->thumb_path !== null;
        $headers = [
            'Content-Type' => $download ? 'application/octet-stream' : ($thumb ? 'image/webp' : $stored->mime),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=600',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'",
        ];

        return Storage::disk($stored->disk)->response(
            $stored->displayPath($thumb),
            $stored->original_name,
            $headers,
            $download ? 'attachment' : 'inline',
        );
    }
}
