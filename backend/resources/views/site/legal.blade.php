{{-- Modelo das páginas legais: aviso de rascunho, índice e texto --}}
@extends('site.layout', ['title' => $title, 'description' => $description])

@section('style')
    .doc { display: grid; gap: 40px; grid-template-columns: 220px minmax(0, 1fr); padding-top: 48px; padding-bottom: 72px; }
    .toc { position: sticky; top: 88px; align-self: start; font-size: 14px; }
    .toc ol { list-style: none; padding: 0; margin: 12px 0 0; display: grid; gap: 2px; }
    .toc a { display: block; padding: 6px 10px; border-radius: 8px; color: var(--muted); text-decoration: none; }
    .toc a:hover, .toc a:focus-visible { color: var(--text); background: var(--surface); }
    article.legal h1 { font-size: clamp(28px, 5vw, 40px); }
    article.legal > p.lead { color: var(--muted); margin: 12px 0 8px; }
    article.legal section { padding: 28px 0 0; scroll-margin-top: 80px; }
    article.legal h2 { font-size: 20px; margin-bottom: 10px; }
    article.legal p, article.legal li { color: #d1d5db; }
    article.legal ul { padding-left: 20px; display: grid; gap: 6px; }
    article.legal strong { color: var(--text); }
    .draft { border: 1px solid #f59e0b; background: rgba(245,158,11,.08); color: #fcd34d; padding: 14px 16px; border-radius: 10px; margin: 16px 0 0; font-size: 14px; }
    .draft code { color: #fde68a; }
    .fill { color: #fcd34d; }
    @media (max-width: 860px) { .doc { grid-template-columns: 1fr; } .toc { position: static; } }
@endsection

@section('content')
    <div class="wrap doc">
        <nav class="toc" aria-label="{{ __('Nesta página') }}">
            <strong>{{ __('Nesta página') }}</strong>
            <ol>
                @foreach ($toc as $id => $label)
                    <li><a href="#{{ $id }}">{{ $label }}</a></li>
                @endforeach
            </ol>
        </nav>

        <article class="legal">
            <h1>{{ $heading }}</h1>
            <p class="lead">{{ __('Versão de :date.', ['date' => \Carbon\Carbon::parse($legal['version'])->translatedFormat('j \d\e F \d\e Y')]) }}</p>

            @if ($legal['draft'])
                <div class="draft" role="note" data-testid="legal-draft">
                    <strong>{{ __('Rascunho.') }}</strong>
                    {{ __('Este texto ainda não passou por revisão jurídica e pode mudar antes do lançamento.') }}
                    @if ($legal['missing'])
                        {{ __('Faltam preencher:') }} <code>{{ implode(', ', $legal['missing']) }}</code>.
                    @endif
                </div>
            @endif

            @yield('legal')
        </article>
    </div>
@endsection
