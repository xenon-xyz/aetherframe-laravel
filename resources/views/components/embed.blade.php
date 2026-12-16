@props(['src', 'title' => 'aetherframe embed', 'lazy' => true, 'manual' => false])
@php
    $frame = \Aetherframe\Sdk\Frame::fromPermalink($src);
@endphp
<iframe {{ $attributes->only(['class', 'id'])->merge([
    'data-aef-src' => $frame->src,
    'data-aef' => $manual ? 'manual' : null,
    'title' => $title,
    'width' => $frame->width,
    'height' => $frame->height,
    'loading' => $lazy ? 'lazy' : 'eager',
    'style' => "width:100%;height:auto;aspect-ratio:{$frame->width} / {$frame->height};border:0;display:block",
]) }}></iframe>
