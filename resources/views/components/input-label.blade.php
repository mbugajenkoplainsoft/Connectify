@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold']) }}>
    {{ $value ?? $slot }}
</label>
