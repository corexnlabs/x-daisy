@props(['color' => null, 'variant' => null])

@php
    use XDaisy\Support\Attributes;

    $messageAttributes = Attributes::prefixed($attributes, 'message');
    $attributes = Attributes::exceptPrefixed($attributes, 'message');
@endphp

<div {{ $attributes->class([
    'daisy-alert',
    'daisy-alert-info' => $color === 'info',
    'daisy-alert-success' => $color === 'success',
    'daisy-alert-warning' => $color === 'warning',
    'daisy-alert-error' => $color === 'error',
    'daisy-alert-soft' => $variant === 'soft',
    'daisy-alert-outline' => $variant === 'outline',
    'daisy-alert-dash' => $variant === 'dash',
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
