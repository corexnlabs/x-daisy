@props(['open' => false, 'variant' => 'arrow'])
@aware(['name' => null])

@include('x-ui::partials.disclosure', [
    'groupName' => $name,
    'open' => $open,
    'variant' => $variant,
    'title' => $title ?? null,
    'slot' => $slot,
    'attributes' => $attributes,
])
