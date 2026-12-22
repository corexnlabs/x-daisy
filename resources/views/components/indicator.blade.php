@props(['horizontal' => 'end', 'vertical' => 'top'])

@php use XDaisy\Support\Attributes; @endphp

<div {{ Attributes::exceptPrefixed($attributes, 'item')->class('daisy-indicator') }}>
    @isset($item)
        <span {{ Attributes::part($attributes, 'item', $item)->class([
            'daisy-indicator-item', (['start' => 'daisy-indicator-start', 'center' => 'daisy-indicator-center', 'end' => 'daisy-indicator-end'][$horizontal] ?? null),
            (['top' => 'daisy-indicator-top', 'middle' => 'daisy-indicator-middle', 'bottom' => 'daisy-indicator-bottom'][$vertical] ?? null),
        ]) }}>{{ $item }}</span>
    @endisset
    {{ $slot }}
</div>
