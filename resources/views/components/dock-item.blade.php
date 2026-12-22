@props(['href' => null, 'active' => false])

@php
    use XDaisy\Support\Attributes;
    $active = filter_var($active, FILTER_VALIDATE_BOOLEAN);
    $item = Attributes::exceptPrefixed($attributes, 'label')->class(['daisy-dock-active' => $active]);
    $labelAttributes = Attributes::part($attributes, 'label', $label ?? null)->class('daisy-dock-label');
@endphp

@if ($href !== null)
    <a href="{{ $href }}" {{ $item->merge($active ? ['aria-current' => 'page'] : []) }}>
        {{ $slot }}
        @isset($label)<span {{ $labelAttributes }}>{{ $label }}</span>@endisset
    </a>
@else
    <button {{ $item->merge(['type' => 'button'] + ($active ? ['aria-pressed' => 'true'] : [])) }}>
        {{ $slot }}
        @isset($label)<span {{ $labelAttributes }}>{{ $label }}</span>@endisset
    </button>
@endif
