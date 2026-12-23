@props([
    'color' => null,
    'variant' => null,
    'size' => null,
    'label' => null,
    'labelEnd' => null,
    'description' => null,
    'descriptionEnd' => null,
    'icon' => null,
    'iconStart' => null,
    'iconEnd' => null,
    'badge' => null,
    'badgeStart' => null,
    'badgeEnd' => null,
    'clearable' => false,
    'clearIcon' => 'x',
    'error' => null,
    'errorDisplay' => 'below',
    'errorIcon' => 'alert-circle',
    'validator' => false,
    'value' => [],
])

@include('x-ui::partials.text-field', ['fieldType' => 'input', 'fieldBehavior' => 'tags-input'])
