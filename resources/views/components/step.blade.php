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
    'daisy-step',
    'daisy-step-neutral' => $color === 'neutral',
    'daisy-step-primary' => $color === 'primary',
    'daisy-step-secondary' => $color === 'secondary',
    'daisy-step-accent' => $color === 'accent',
    'daisy-step-info' => $color === 'info',
    'daisy-step-success' => $color === 'success',
    'daisy-step-warning' => $color === 'warning',
    'daisy-step-error' => $color === 'error',
]) }}>
    @isset($marker)
        <span {{ $markerAttributes->class('daisy-step-icon') }}>{{ $marker }}</span>
    @endisset

    <span {{ $labelAttributes->class('min-w-0') }}>{{ $slot->isNotEmpty() ? $slot : $label }}</span>
</li>
