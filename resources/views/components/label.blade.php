@props(['floating' => false])

@php
    use XDaisy\Support\Attributes;
    $floating = filter_var($floating, FILTER_VALIDATE_BOOLEAN);
    $textAttributes = Attributes::part($attributes, 'text', $text ?? null);
@endphp

<label {{ Attributes::exceptPrefixed($attributes, 'text')->class($floating ? 'daisy-floating-label' : 'daisy-label') }}>
    {{ $slot }}
    @isset($text)
        <span {{ $textAttributes }}>{{ $text }}</span>
    @endisset
</label>
