@props(['tag', 'link' => false])

@php($classes = 'inline-block rounded-full border border-line bg-page px-2.5 py-1 text-xs font-medium text-muted')

@if ($link)
    <a href="{{ route('tags.show', ['tag' => $tag->slug]) }}" {{ $attributes->merge(['class' => $classes.' hover:text-accent']) }}>{{ $tag->name }}</a>
@else
    <span {{ $attributes->merge(['class' => $classes]) }}>{{ $tag->name }}</span>
@endif