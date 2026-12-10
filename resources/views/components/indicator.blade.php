@props(['horizontal' => 'end', 'vertical' => 'top'])

@php use XDaisy\Support\Attributes; @endphp

<div {{ Attributes::exceptPrefixed($attributes, 'item')->class('indicator') }}>
    @isset($item)
        <span {{ Attributes::part($attributes, 'item', $item)->class([
            'indicator-item', (['start' => 'indicator-start', 'center' => 'indicator-center', 'end' => 'indicator-end'][$horizontal] ?? null),
            (['top' => 'indicator-top', 'middle' => 'indicator-middle', 'bottom' => 'indicator-bottom'][$vertical] ?? null),
        ]) }}>{{ $item }}</span>
    @endisset
    {{ $slot }}
</div>
