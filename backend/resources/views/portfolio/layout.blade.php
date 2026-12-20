{{-- Página pública do portfólio: HTML leve, sem JavaScript, mesma paleta do app --}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="profile">
    <meta property="og:site_name" content="Artzen">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical }}">
    @if ($ogImage)
        <meta property="og:image" content="{{ route('portfolio.public.image', ['slug' => $profile->slug, 'file' => $ogImage]) }}">
        <meta name="twitter:card" content="summary_large_image">
    @else
        <meta name="twitter:card" content="summary">
    @endif
    <meta name="theme-color" content="#111318">
    <style>
        :root { color-scheme: dark; --bg:#111318; --surface:#191c24; --surface-2:#222633; --border:#2a2f3d; --text:#f3f4f6; --muted:#9ca3af; --brand:#8b5cf6; --brand-text:#a78bfa; }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--text); font: 16px/1.55 Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; }
        a { color: inherit; }
        img { display: block; max-width: 100%; }
        .wrap { max-width: 1120px; margin: 0 auto; padding: 0 20px; }
        .banner { aspect-ratio: 16 / 5; min-height: 140px; max-height: 360px; width: 100%; object-fit: cover; background: var(--surface-2); }
        .banner--empty { background: linear-gradient(135deg, #1d1a2e, #191c24); }
        .head { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 16px 20px; margin-top: -48px; }
        .head--nobanner { margin-top: 40px; }
        .avatar { width: 112px; height: 112px; border-radius: 50%; object-fit: cover; border: 4px solid var(--bg); background: var(--surface-2); flex: none; }
        .avatar--empty { display: flex; align-items: center; justify-content: center; font-size: 40px; font-weight: 600; color: var(--brand-text); }
        h1 { margin: 0; font-size: clamp(26px, 5vw, 36px); line-height: 1.15; letter-spacing: -0.02em; }
        h2 { margin: 0 0 16px; font-size: 20px; letter-spacing: -0.01em; }
        .bio { margin: 16px 0 0; max-width: 68ch; color: var(--muted); white-space: pre-line; }
        .links { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 16px; }
        .pill { display: inline-flex; align-items: center; min-height: 36px; padding: 6px 14px; border: 1px solid var(--border); border-radius: 999px; background: var(--surface); color: var(--text); text-decoration: none; font-size: 14px; }
        .pill:hover, .pill:focus-visible { border-color: var(--brand); }
        .pill[aria-current="page"] { background: var(--brand); border-color: var(--brand); color: #fff; }
        a:focus-visible { outline: 2px solid var(--brand); outline-offset: 2px; }
        section { margin-top: 48px; }
        .grid { display: grid; gap: 16px; grid-template-columns: repeat(auto-fill, minmax(min(100%, 240px), 1fr)); }
        .grid--featured { grid-template-columns: repeat(auto-fill, minmax(min(100%, 340px), 1fr)); }
        .card { display: block; overflow: hidden; border: 1px solid var(--border); border-radius: 12px; background: var(--surface); text-decoration: none; transition: border-color .15s; }
        .card:hover { border-color: var(--brand); }
        .card img { width: 100%; aspect-ratio: 1; object-fit: cover; background: var(--surface-2); }
        .grid--featured .card img { aspect-ratio: 4 / 3; }
        .card-body { padding: 10px 14px 12px; }
        .card-title { margin: 0; font-size: 15px; font-weight: 600; }
        .card-meta { margin: 2px 0 0; color: var(--muted); font-size: 13px; }
        .px { image-rendering: pixelated; }
        .filters { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
        .empty { padding: 48px 16px; border: 1px dashed var(--border); border-radius: 12px; color: var(--muted); text-align: center; }
        .back { display: inline-block; margin: 24px 0 8px; color: var(--muted); text-decoration: none; font-size: 14px; }
        .back:hover { color: var(--text); }
        .work-images { display: grid; gap: 16px; margin-top: 24px; }
        .work-images img { margin: 0 auto; border-radius: 12px; background: var(--surface-2); max-height: 85vh; width: auto; }
        .tags { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 12px; }
        .tag { padding: 2px 10px; border-radius: 999px; background: var(--surface-2); color: var(--muted); font-size: 13px; text-decoration: none; }
        footer.wrap { margin: 64px auto 32px; color: var(--muted); font-size: 13px; text-align: center; }
        footer a { color: var(--brand-text); text-decoration: none; }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
    </style>
</head>
<body>
    <main>
        @yield('content')
    </main>
    @if ($branding ?? true)
        <footer class="wrap">{{ __('Portfólio feito com') }} <a href="/">Artzen</a></footer>
    @endif
</body>
</html>
