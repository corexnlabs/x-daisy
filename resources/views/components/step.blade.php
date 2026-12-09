@props(['label' => null, 'color' => null, 'current' => false])

@php
    use XDaisy\Support\Attributes;

    $markerAttributes = Attributes::prefixed($attributes, 'marker');
    $labelAttributes = Attributes::prefixed($attributes, 'label');
    $attributes = Attributes::exceptPrefixed($attributes, 'marker', 'label');

    if (isset($marker)) {
        $markerAttributes = $marker->attributes->merge($markerAttributes->getAttributes(), escape: false);
    }

    if (filter_var($current, FILTER_VALIDATE_BOOLEAN)) {
        $attributes = $attributes->merge(['aria-current' => 'step']);
    }
@endphp

<li {{ $attributes->class([
    'step',
    'step-neutral' => $color === 'neutral',
    'step-primary' => $color === 'primary',
    'step-secondary' => $color === 'secondary',
    'step-accent' => $color === 'accent',
    'step-info' => $color === 'info',
    'step-success' => $color === 'success',
    'step-warning' => $color === 'warning',
    'step-error' => $color === 'error',
]) }}>
    @isset($marker)
        <span {{ $markerAttributes->class('step-icon') }}>{{ $marker }}</span>
    @endisset

    <span {{ $labelAttributes->class('min-w-0') }}>{{ $slot->isNotEmpty() ? $slot : $label }}</span>
</li>
