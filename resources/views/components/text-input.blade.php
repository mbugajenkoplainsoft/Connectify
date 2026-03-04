@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'input-y2k']) }}>
