@props(['title' => null])

@php
    use XDaisy\Support\Attributes;

    $legendAttributes = Attributes::part($attributes, 'legend', $legend ?? null);
    $descriptionAttributes = Attributes::part($attributes, 'description', $description ?? null);
@endphp

<fieldset {{ Attributes::exceptPrefixed($attributes, 'legend', 'description')->class('daisy-fieldset') }}>
    @if (isset($legend) || $title !== null)
        <legend {{ $legendAttributes->class('daisy-fieldset-legend') }}>{{ $legend ?? $title }}</legend>
    @endif
    {{ $slot }}
    @isset($description)
        <div {{ $descriptionAttributes->class('daisy-fieldset-label') }}>{{ $description }}</div>
    @endisset
</fieldset>
