{{-- Páginas públicas do produto: HTML leve, sem JavaScript, mesma paleta do app --}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Artzen">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary">
    <meta name="theme-color" content="#111318">
    <style>
        :root { color-scheme: dark; --bg:#111318; --surface:#191c24; --surface-2:#222633; --border:#2a2f3d; --text:#f3f4f6; --muted:#9ca3af; --brand:#7c3aed; --brand-text:#a78bfa; --success:#22c55e; }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body { margin: 0; background: var(--bg); color: var(--text); font: 16px/1.6 Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; -webkit-font-smoothing: antialiased; }
        a { color: inherit; }
        .wrap { max-width: 1120px; margin: 0 auto; padding: 0 20px; }
        .skip { position: absolute; left: -999px; } .skip:focus { left: 16px; top: 12px; background: var(--surface); padding: 8px 12px; border-radius: 8px; z-index: 10; }
        header.top { border-bottom: 1px solid var(--border); position: sticky; top: 0; background: rgba(17,19,24,.88); backdrop-filter: blur(8px); z-index: 5; }
        header.top .wrap { display: flex; align-items: center; justify-content: space-between; gap: 16px; height: 64px; }
        .logo { display: inline-flex; align-items: center; gap: 10px; font-weight: 600; font-size: 17px; text-decoration: none; }
        .logo i { display: grid; grid-template-columns: 1fr 1fr; gap: 2px; width: 26px; height: 26px; padding: 5px; border-radius: 7px; background: var(--brand); }
        .logo i b { background: #fff; border-radius: 1.5px; } .logo i b:nth-child(4) { opacity: .55; }
        nav.links { display: flex; align-items: center; gap: 4px; font-size: 14px; }
        nav.links a { text-decoration: none; color: var(--muted); padding: 8px 10px; border-radius: 8px; }
        nav.links a:hover, nav.links a:focus-visible { color: var(--text); background: var(--surface); }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 40px; padding: 0 16px; border-radius: 10px; font-weight: 500; font-size: 14px; text-decoration: none; border: 1px solid transparent; transition: background .15s, border-color .15s; }
        .btn--primary { background: var(--brand); color: #fff !important; } .btn--primary:hover { background: #6d28d9; }
        .btn--ghost { border-color: var(--border); color: var(--text); } .btn--ghost:hover { background: var(--surface); }
        .btn--lg { height: 48px; padding: 0 22px; font-size: 15px; }
        a:focus-visible, .btn:focus-visible { outline: 2px solid var(--brand-text); outline-offset: 2px; }
        h1, h2, h3 { line-height: 1.2; letter-spacing: -.02em; margin: 0; }
        .muted { color: var(--muted); }
        section { padding: 72px 0; scroll-margin-top: 48px; }
        .eyebrow { color: var(--brand-text); font-size: 13px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; margin: 0 0 12px; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 22px; }
        footer.bottom { border-top: 1px solid var(--border); padding: 28px 0 40px; font-size: 14px; color: var(--muted); }
        footer.bottom .wrap { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; }
        footer.bottom a { text-decoration: none; } footer.bottom a:hover { color: var(--text); }
        @media (max-width: 640px) { nav.links .hide-sm { display: none; } section { padding: 52px 0; } }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } * { transition: none !important; } }
        @yield('style')
    </style>
</head>
<body>
    <a class="skip" href="#conteudo">{{ __('Pular para o conteúdo') }}</a>
    <header class="top">
        <div class="wrap">
            <a class="logo" href="{{ route('site.home') }}" aria-label="Artzen"><i aria-hidden="true"><b></b><b></b><b></b><b></b></i>Artzen</a>
            <nav class="links" aria-label="{{ __('Principal') }}">
                <a class="hide-sm" href="{{ route('site.home') }}#planos">{{ __('Planos') }}</a>
                <a class="hide-sm" href="{{ route('site.help') }}">{{ __('Ajuda') }}</a>
                <a href="/login">{{ __('Entrar') }}</a>
                <a class="btn btn--primary" href="/register">{{ __('Criar conta') }}</a>
            </nav>
        </div>
    </header>
    <main id="conteudo">
        @yield('content')
    </main>
    <footer class="bottom">
        <div class="wrap">
            <span>© {{ date('Y') }} Artzen</span>
            <span><a href="{{ route('site.help') }}">{{ __('Ajuda') }}</a> · <a href="{{ route('site.home') }}#planos">{{ __('Planos') }}</a> · <a href="{{ route('site.terms') }}">{{ __('Termos de uso') }}</a> · <a href="{{ route('site.privacy') }}">{{ __('Privacidade') }}</a> · <a href="/login">{{ __('Entrar') }}</a></span>
        </div>
    </footer>
</body>
</html>
