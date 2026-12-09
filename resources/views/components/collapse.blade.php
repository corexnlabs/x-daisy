@props(['open' => false, 'variant' => 'arrow'])

@include('x-ui::partials.disclosure', [
    'groupName' => null,
    'open' => $open,
    'variant' => $variant,
    'title' => $title ?? null,
    'slot' => $slot,
    'attributes' => $attributes,
])
