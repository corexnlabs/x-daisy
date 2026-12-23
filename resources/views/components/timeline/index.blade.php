@props(['direction' => 'vertical', 'compact' => false, 'snapIcon' => false])

<ol {{ $attributes->class([
    'daisy-timeline',
    'daisy-timeline-vertical' => $direction === 'vertical',
    'daisy-timeline-horizontal' => $direction === 'horizontal',
    'daisy-timeline-compact' => filter_var($compact, FILTER_VALIDATE_BOOLEAN),
    'daisy-timeline-snap-icon' => filter_var($snapIcon, FILTER_VALIDATE_BOOLEAN),
]) }}>
    {{ $slot }}
</ol>
