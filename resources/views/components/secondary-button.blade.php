<button {{ $attributes->merge(['type' => 'button', 'class' => 'px-4 py-2 bg-y2k-blue/20 text-y2k hover:bg-y2k-blue/40 font-subheader rounded-y2k border border-y2k-blue/40 transition']) }}>
    {{ $slot }}
</button>
