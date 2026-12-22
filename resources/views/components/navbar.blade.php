@php use XDaisy\Support\Attributes; @endphp

<nav {{ Attributes::exceptPrefixed($attributes, 'start', 'center', 'end')->class('daisy-navbar') }}>
    @isset($start)<div {{ Attributes::part($attributes, 'start', $start)->class('daisy-navbar-start') }}>{{ $start }}</div>@endisset
    @if (isset($center) || $slot->isNotEmpty())
        <div {{ Attributes::part($attributes, 'center', $center ?? null)->class('daisy-navbar-center') }}>{{ $center ?? $slot }}</div>
    @endif
    @isset($end)<div {{ Attributes::part($attributes, 'end', $end)->class('daisy-navbar-end') }}>{{ $end }}</div>@endisset
</nav>
