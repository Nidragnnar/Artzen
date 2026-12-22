@extends('portfolio.layout', [
    'title' => $profile->display_name.' · Portfólio',
    'canonical' => route('portfolio.public', ['slug' => $profile->slug]),
])

@section('content')
    @if ($profile->banner_file_id)
        <img class="banner" src="{{ route('portfolio.public.image', ['slug' => $profile->slug, 'file' => $profile->banner_file_id]) }}" alt="">
    @else
        <div class="banner banner--empty" aria-hidden="true"></div>
    @endif

    <div class="wrap">
        <header>
            <div class="head">
                @if ($profile->avatar_file_id)
                    <img class="avatar" src="{{ route('portfolio.public.image', ['slug' => $profile->slug, 'file' => $profile->avatar_file_id, 'miniatura' => 1]) }}" alt="{{ $profile->display_name }}">
                @else
                    <div class="avatar avatar--empty" aria-hidden="true">{{ mb_strtoupper(mb_substr($profile->display_name, 0, 1)) }}</div>
                @endif
                <h1>{{ $profile->display_name }}</h1>
            </div>
            @if ($profile->bio)
                <p class="bio">{{ $profile->bio }}</p>
            @endif
            @if (count($profile->social_links))
                <nav class="links" aria-label="{{ __('Redes sociais') }}">
                    @foreach ($profile->social_links as $link)
                        <a class="pill" href="{{ $link['url'] }}" rel="me noopener noreferrer nofollow" target="_blank">{{ $link['label'] }}</a>
                    @endforeach
                </nav>
            @endif
        </header>

        @if ($featured->isNotEmpty())
            <section aria-labelledby="destaques">
                <h2 id="destaques">{{ __('Destaques') }}</h2>
                <div class="grid grid--featured">
                    @foreach ($featured as $item)
                        @include('portfolio._card')
                    @endforeach
                </div>
            </section>
        @endif

        <section aria-labelledby="galeria">
            <h2 id="galeria">{{ __('Trabalhos') }}</h2>
            @if ($categories->isNotEmpty() || $tag !== '')
                <nav class="filters" aria-label="{{ __('Categorias') }}">
                    <a class="pill" href="{{ route('portfolio.public', ['slug' => $profile->slug]) }}" @if ($category === '' && $tag === '') aria-current="page" @endif>{{ __('Todos') }}</a>
                    @foreach ($categories as $name)
                        <a class="pill" href="{{ route('portfolio.public', ['slug' => $profile->slug, 'categoria' => $name]) }}" @if ($category === $name) aria-current="page" @endif>{{ $name }}</a>
                    @endforeach
                    @if ($tag !== '')
                        <span class="pill" aria-current="page">#{{ $tag }}</span>
                    @endif
                </nav>
            @endif
            @if ($items->isEmpty())
                <p class="empty">{{ __('Nenhum trabalho publicado ainda.') }}</p>
            @else
                <div class="grid">
                    @foreach ($items as $item)
                        @include('portfolio._card')
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
