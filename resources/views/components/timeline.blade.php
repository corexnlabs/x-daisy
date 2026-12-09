@props(['direction' => 'vertical', 'compact' => false, 'snapIcon' => false])

<ol {{ $attributes->class([
    'timeline',
    'timeline-vertical' => $direction === 'vertical',
    'timeline-horizontal' => $direction === 'horizontal',
    'timeline-compact' => filter_var($compact, FILTER_VALIDATE_BOOLEAN),
    'timeline-snap-icon' => filter_var($snapIcon, FILTER_VALIDATE_BOOLEAN),
]) }}>
    {{ $slot }}
</ol>
