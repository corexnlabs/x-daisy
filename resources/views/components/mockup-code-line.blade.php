@props(['prefix' => null])

@php use XDaisy\Support\Attributes; @endphp

<pre {{ Attributes::exceptPrefixed($attributes, 'code')->merge(['data-prefix' => $prefix]) }}><code {{ Attributes::part($attributes, 'code', $slot) }}>{{ $slot }}</code></pre>
