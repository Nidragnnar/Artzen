<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Portfolio\PublicPortfolio;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Página pública do portfólio (/@slug), em HTML do servidor: indexável e com prévia
 * de link (Open Graph) no Discord, X, WhatsApp etc. Sem sessão nem cookies.
 */
class PortfolioPageController extends Controller
{
    public function __construct(private PublicPortfolio $portfolio) {}

    public function show(Request $request, string $slug): Response
    {
        $profile = $this->portfolio->profile($slug) ?? abort(404);
        $items = $this->portfolio->items($profile);
        $categories = $items->pluck('category')->filter()->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();
        $category = $request->string('categoria')->toString();
        $tag = $request->string('tag')->toString();

        $visible = $items
            ->when($category !== '', fn ($c) => $c->filter(fn ($i) => $i->category === $category))
            ->when($tag !== '', fn ($c) => $c->filter(fn ($i) => $i->tags->contains('slug', $tag)));

        return $this->page('portfolio.show', [
            'profile' => $profile,
            'featured' => $category === '' && $tag === '' ? $items->where('is_featured', true)->values() : collect(),
            'items' => $visible->values(),
            'categories' => $categories,
            'category' => $category,
            'tag' => $tag,
            'ogImage' => $profile->banner_file_id ?? $items->first()->cover_file_id ?? $profile->avatar_file_id,
            'description' => Str::limit((string) $profile->bio, 180) ?: __('Portfólio de :name', ['name' => $profile->display_name]),
        ]);
    }

    public function item(string $slug, string $item): Response
    {
        $profile = $this->portfolio->profile($slug) ?? abort(404);
        $work = $this->portfolio->item($profile, $item) ?? abort(404);

        return $this->page('portfolio.item', [
            'profile' => $profile,
            'item' => $work,
            'ogImage' => $work->cover_file_id,
            'description' => Str::limit((string) $work->description, 180) ?: $profile->display_name,
        ]);
    }

    /**
     * Imagem pública: só se estiver em uso no portfólio publicado. Despublicar corta o acesso.
     */
    public function image(Request $request, string $slug, string $file): StreamedResponse
    {
        $profile = $this->portfolio->profile($slug) ?? abort(404);
        $stored = $this->portfolio->publicImage($profile, $file) ?? abort(404);
        // ?miniatura=1 nas grades da página (ADR 0019)
        $thumb = $request->boolean('miniatura') && $stored->thumb_path !== null;

        return Storage::disk($stored->disk)->response($stored->displayPath($thumb), null, [
            'Content-Type' => $thumb ? 'image/webp' : $stored->mime,
            'X-Content-Type-Options' => 'nosniff',
            // Cache curto: despublicar ou tornar privado vale em até 1 minuto para quem já abriu
            'Cache-Control' => 'public, max-age=60',
            'Content-Security-Policy' => "default-src 'none'",
        ], 'inline');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(string $view, array $data): Response
    {
        // Plano Free mostra "feito com Artzen" no rodapé
        $data['branding'] = ! $this->portfolio->isCustom($data['profile']);

        return response()->view($view, $data)->withHeaders([
            // Sempre confere com o servidor: despublicar tira a página do ar na hora
            'Cache-Control' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'",
        ]);
    }
}
