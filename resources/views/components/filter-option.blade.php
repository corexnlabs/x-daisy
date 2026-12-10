@props(['label', 'reset' => false])

<input {{ $attributes->except('type')->class(['btn', 'filter-reset' => filter_var($reset, FILTER_VALIDATE_BOOLEAN)])->merge(['type' => 'radio', 'aria-label' => $label]) }}>
