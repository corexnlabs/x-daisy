@props(['term' => null])

@php
    use XDaisy\Support\Attributes;

    $root = Attributes::exceptPrefixed($attributes, 'term', 'description');
    $termAttributes = Attributes::part($attributes, 'term', $term);
    $descriptionAttributes = Attributes::part($attributes, 'description', $description ?? null);
@endphp

<div {{ $root }}>
    <dt {{ $termAttributes->class('min-w-0 wrap-anywhere') }}>{{ $term }}</dt>
    <dd {{ $descriptionAttributes->class('text-base-content/80') }}>{{ $description ?? $slot }}</dd>
</div>
