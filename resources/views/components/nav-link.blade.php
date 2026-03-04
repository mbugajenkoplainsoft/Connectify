@props(['active'])

@php
$classes = ($active ?? false)
            ? 'font-subheader text-y2k-pink font-bold transition'
            : 'font-subheader text-y2k hover:text-y2k-pink transition';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
