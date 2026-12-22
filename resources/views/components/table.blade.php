@props(['size' => null, 'zebra' => false, 'pinRows' => false, 'pinCols' => false, 'scroll' => true])

@php
    use XDaisy\Support\Attributes;
    $scroll = filter_var($scroll, FILTER_VALIDATE_BOOLEAN);
    $scrollAttributes = Attributes::prefixed($attributes, 'scroll')->class('max-w-full overflow-x-auto');
    if ($scrollAttributes->has('aria-label') || $scrollAttributes->has('aria-labelledby')) {
        $scrollAttributes = $scrollAttributes->merge(['tabindex' => '0', 'role' => 'region']);
    }
@endphp

@if ($scroll)<div {{ $scrollAttributes }}>@endif
    <table {{ Attributes::exceptPrefixed($attributes, 'scroll')->class([
        'daisy-table', ([
            'xs' => 'daisy-table-xs',
            'sm' => 'daisy-table-sm',
            'md' => 'daisy-table-md',
            'lg' => 'daisy-table-lg',
            'xl' => 'daisy-table-xl',
        ][$size] ?? null),
        'daisy-table-zebra' => filter_var($zebra, FILTER_VALIDATE_BOOLEAN),
        'daisy-table-pin-rows' => filter_var($pinRows, FILTER_VALIDATE_BOOLEAN),
        'daisy-table-pin-cols' => filter_var($pinCols, FILTER_VALIDATE_BOOLEAN),
    ]) }}>{{ $slot }}</table>
@if ($scroll)</div>@endif
