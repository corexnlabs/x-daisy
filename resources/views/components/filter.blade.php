@props(['as' => 'div'])

@if ($as === 'form')
    <form {{ $attributes->class('filter') }}>{{ $slot }}</form>
@else
    <div {{ $attributes->class('filter') }}>{{ $slot }}</div>
@endif
