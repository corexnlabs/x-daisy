@props(['box' => null, 'connector' => 'auto'])

@php
    use XDaisy\Support\Attributes;

    $beforeAttributes = Attributes::prefixed($attributes, 'before');
    $afterAttributes = Attributes::prefixed($attributes, 'after');
    $startAttributes = Attributes::prefixed($attributes, 'start');
    $middleAttributes = Attributes::prefixed($attributes, 'middle');
    $endAttributes = Attributes::prefixed($attributes, 'end');

    $attributes = Attributes::exceptPrefixed($attributes, 'before', 'after', 'start', 'middle', 'end');
    $connector = in_array($connector, ['before', 'after', 'both', 'none'], true) ? $connector : 'auto';
    $end ??= $slot->isNotEmpty() ? $slot : null;
@endphp

<li {{ $attributes->class([
    '[&:first-child>hr:first-child]:hidden [&:last-child>hr:last-child]:hidden' => $connector === 'auto',
]) }}>
    @if (in_array($connector, ['auto', 'before', 'both'], true))
        <hr {{ $beforeAttributes->merge(['aria-hidden' => 'true']) }} />
    @endif

    @isset($start)
        <div {{ $start->attributes->merge($startAttributes->getAttributes(), escape: false)->class([
            'daisy-timeline-start',
            'daisy-timeline-box' => in_array($box, ['start', 'both'], true),
        ]) }}>{{ $start }}</div>
    @endisset

    @isset($middle)
        <div {{ $middle->attributes->merge($middleAttributes->getAttributes(), escape: false)->class('daisy-timeline-middle') }}>{{ $middle }}</div>
    @endisset

    @isset($end)
        <div {{ $end->attributes->merge($endAttributes->getAttributes(), escape: false)->class([
            'daisy-timeline-end',
            'daisy-timeline-box' => in_array($box, ['end', 'both'], true),
        ]) }}>{{ $end }}</div>
    @endisset

    @if (in_array($connector, ['auto', 'after', 'both'], true))
        <hr {{ $afterAttributes->merge(['aria-hidden' => 'true']) }} />
    @endif
</li>
