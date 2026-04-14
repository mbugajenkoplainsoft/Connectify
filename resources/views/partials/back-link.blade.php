@props([
    'href',
    'label',
])

<a href="{{ $href }}"
   class="inline-flex items-center gap-2 font-subheader text-y2k-violet/80 hover:text-y2k text-sm mb-8 transition-colors">
    {{ $label }}
</a>
