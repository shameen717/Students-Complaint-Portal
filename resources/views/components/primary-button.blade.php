<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn btn-lux']) }}>
    {{ $slot }}
</button>
