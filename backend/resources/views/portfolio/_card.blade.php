{{-- Cartão de trabalho na galeria --}}
<a class="card" href="{{ route('portfolio.public.item', ['slug' => $profile->slug, 'item' => $item->id]) }}">
    <img src="{{ route('portfolio.public.image', ['slug' => $profile->slug, 'file' => $item->cover_file_id, 'miniatura' => 1]) }}"
         alt="{{ $item->title }}" loading="lazy"
         @class(['px' => ($item->cover?->width ?? 9999) <= 512])>
    <div class="card-body">
        <p class="card-title">{{ $item->title }}</p>
        @if ($item->category)
            <p class="card-meta">{{ $item->category }}</p>
        @endif
    </div>
</a>
