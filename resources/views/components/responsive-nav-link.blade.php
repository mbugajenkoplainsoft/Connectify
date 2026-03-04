@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 text-start font-subheader text-y2k-pink rounded-y2k bg-y2k-blue/20 transition'
            : 'block w-full ps-3 pe-4 py-2 text-start font-subheader text-y2k hover:text-y2k-pink hover:bg-y2k-blue/20 rounded-y2k transition';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
