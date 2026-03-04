<button {{ $attributes->merge(['type' => 'submit', 'class' => 'px-4 py-2 bg-red-500/30 text-red-600 hover:bg-red-500/50 font-subheader rounded-y2k border border-red-400/50 transition']) }}>
    {{ $slot }}
</button>
