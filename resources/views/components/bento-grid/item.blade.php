@props(['colSpan' => 1, 'rowSpan' => 1])

@php
    $colSpan = filter_var($colSpan, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
    $rowSpan = filter_var($rowSpan, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
@endphp

<div {{ $attributes
    ->class('min-w-0 [grid-column:span_min(var(--bento-columns,1),var(--bento-col-span))] @min-[30rem]/bento:[grid-row:span_var(--bento-row-span)]')
    ->style("--bento-col-span: $colSpan; --bento-row-span: $rowSpan") }}>
    {{ $slot }}
</div>
