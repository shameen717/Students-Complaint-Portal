@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'alert alert-success lux-alert']) }}>
        {{ $status }}
    </div>
@endif
