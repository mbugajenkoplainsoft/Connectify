@php
    $isGerman = app()->getLocale() === 'de';
@endphp

<nav class="flex flex-wrap items-center justify-center gap-x-4 gap-y-2 text-xs font-sans text-y2k-violet/60" aria-label="{{ $isGerman ? 'Rechtliche Links' : 'Legal links' }}">
    <a href="{{ route('legal.imprint') }}" class="hover:text-y2k transition">
        {{ $isGerman ? 'Impressum' : 'Imprint' }}
    </a>
    <a href="{{ route('legal.privacy') }}" class="hover:text-y2k transition">
        {{ $isGerman ? 'Datenschutz' : 'Privacy' }}
    </a>
</nav>
