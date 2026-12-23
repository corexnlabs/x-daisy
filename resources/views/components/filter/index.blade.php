@props(['as' => 'div'])

@if ($as === 'form')
    <form {{ $attributes->class('daisy-filter') }}>{{ $slot }}</form>
@else
    <div {{ $attributes->class('daisy-filter') }}>{{ $slot }}</div>
@endif
