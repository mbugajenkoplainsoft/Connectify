@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'p-4 bg-emerald-300/20 rounded-y2k border border-emerald-300/40 font-subheader text-sm text-emerald-700']) }}>
        {{ $status }}
    </div>
@endif
