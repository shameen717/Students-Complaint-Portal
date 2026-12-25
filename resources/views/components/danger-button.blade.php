<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn btn-danger btn-round']) }}>
    {{ $slot }}
</button>
