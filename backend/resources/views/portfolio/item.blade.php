@extends('portfolio.layout', [
    'title' => $item->title.' · '.$profile->display_name,
    'canonical' => route('portfolio.public.item', ['slug' => $profile->slug, 'item' => $item->id]),
])

@section('content')
    <div class="wrap">
        <a class="back" href="{{ route('portfolio.public', ['slug' => $profile->slug]) }}">← {{ $profile->display_name }}</a>
        <h1>{{ $item->title }}</h1>
        @if ($item->category)
            <p class="card-meta">{{ $item->category }}</p>
        @endif
        @if ($item->tags->isNotEmpty())
            <div class="tags">
                @foreach ($item->tags as $tag)
                    <a class="tag" href="{{ route('portfolio.public', ['slug' => $profile->slug, 'tag' => $tag->slug]) }}">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif
        @if ($item->description)
            <p class="bio">{{ $item->description }}</p>
        @endif

        <div class="work-images">
            @foreach (collect([$item->cover_file_id])->merge($item->images->pluck('id'))->unique() as $fileId)
                @php($file = $fileId === $item->cover_file_id ? $item->cover : $item->images->firstWhere('id', $fileId))
                <img src="{{ route('portfolio.public.image', ['slug' => $profile->slug, 'file' => $fileId]) }}"
                     alt="{{ $item->title }}" @if (! $loop->first) loading="lazy" @endif
                     @if ($file?->width) width="{{ $file->width }}" height="{{ $file->height }}" @endif
                     @class(['px' => ($file?->width ?? 9999) <= 512])>
            @endforeach
        </div>
    </div>
@endsection
