@props(['label', 'icon' => 'mdi-information-outline'])

<div {{ $attributes->merge(['class' => 'col-md-6 mb-3']) }}>
    <div class="d-flex align-items-start p-3 border rounded-3 h-100">
        <i class="mdi {{ $icon }} fs-4 me-2"></i>
        <div>
            <small class="text-muted d-block">{{ $label }}</small>
            <div class="fw-semibold">{{ $slot }}</div>
        </div>
    </div>
</div>
