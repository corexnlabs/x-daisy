@props([
    'color' => null,
    'size' => null,
    'label' => null,
    'description' => null,
    'error' => null,
])

@include('x-ui::partials.choice', ['control' => 'checkbox', 'type' => 'checkbox'])
