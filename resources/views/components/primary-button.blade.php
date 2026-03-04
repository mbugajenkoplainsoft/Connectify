<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn-gradient px-6 py-2']) }}>
    {{ $slot }}
</button>
