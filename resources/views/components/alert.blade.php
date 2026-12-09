@props(['color' => null, 'variant' => null])

@php
    use XDaisy\Support\Attributes;

    $messageAttributes = Attributes::prefixed($attributes, 'message');
    $attributes = Attributes::exceptPrefixed($attributes, 'message');
@endphp

<div {{ $attributes->class([
    'alert',
    'alert-info' => $color === 'info',
    'alert-success' => $color === 'success',
    'alert-warning' => $color === 'warning',
    'alert-error' => $color === 'error',
    'alert-soft' => $variant === 'soft',
    'alert-outline' => $variant === 'outline',
    'alert-dash' => $variant === 'dash',
]) }}>
    @isset($prepend)
        <div {{ $prepend->attributes }}>{{ $prepend }}</div>
    @endisset

    <div {{ $messageAttributes }}>
        @isset($title)
            <div {{ $title->attributes->class('font-bold') }}>{{ $title }}</div>
        @endisset

        {{ $slot }}
    </div>

    @isset($append)
        <div {{ $append->attributes }}>{{ $append }}</div>
    @endisset
</div>
