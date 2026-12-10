@props(['title' => null])

@php
    use XDaisy\Support\Attributes;

    $legendAttributes = Attributes::part($attributes, 'legend', $legend ?? null);
    $descriptionAttributes = Attributes::part($attributes, 'description', $description ?? null);
@endphp

<fieldset {{ Attributes::exceptPrefixed($attributes, 'legend', 'description')->class('fieldset') }}>
    @if (isset($legend) || $title !== null)
        <legend {{ $legendAttributes->class('fieldset-legend') }}>{{ $legend ?? $title }}</legend>
    @endif
    {{ $slot }}
    @isset($description)
        <div {{ $descriptionAttributes->class('fieldset-label') }}>{{ $description }}</div>
    @endisset
</fieldset>
