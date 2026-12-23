@php use XDaisy\Support\Attributes; @endphp

<div {{ Attributes::exceptPrefixed($attributes, 'zone')->class('daisy-hover-3d motion-reduce:[&>*]:!transform-none motion-reduce:[&>*]:!transition-none') }}>
    {{ $slot }}
    @for ($zone = 0; $zone < 8; $zone++)
        <div aria-hidden="true" {{ Attributes::prefixed($attributes, 'zone')->except('aria-hidden') }}></div>
    @endfor
</div>
