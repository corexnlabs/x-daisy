@props(['href' => null, 'current' => false])

@php
    use XDaisy\Support\Attributes;
    $link = Attributes::exceptPrefixed($attributes, 'item');
@endphp

<li {{ Attributes::prefixed($attributes, 'item') }}>
    @if (filter_var($current, FILTER_VALIDATE_BOOLEAN))
        <span {{ $link->merge(['aria-current' => 'page']) }}>{{ $slot }}</span>
    @elseif ($href !== null)
        <a href="{{ $href }}" {{ $link }}>{{ $slot }}</a>
    @else
        <span {{ $link }}>{{ $slot }}</span>
    @endif
</li>
