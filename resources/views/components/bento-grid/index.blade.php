@props(['columns' => 3])

@php
    use XDaisy\Support\Attributes;

    $wideColumns = match ((string) $columns) {
        '2' => null,
        '4' => '@min-[52rem]/bento:[--bento-columns:4]',
        default => '@min-[52rem]/bento:[--bento-columns:3]',
    };
@endphp

<div {{ Attributes::exceptPrefixed($attributes, 'grid')->class('@container/bento min-w-0') }}>
    <div {{ Attributes::prefixed($attributes, 'grid')->class([
        'grid auto-rows-[minmax(8rem,auto)] grid-cols-[repeat(var(--bento-columns),minmax(0,1fr))] gap-4',
        '[--bento-columns:1] @min-[30rem]/bento:[--bento-columns:2]',
        $wideColumns,
    ]) }}>
        {{ $slot }}
    </div>
</div>
