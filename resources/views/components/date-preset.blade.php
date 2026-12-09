@props(['preset' => null, 'value' => null, 'size' => 'sm', 'variant' => 'outline'])

<x-ui::button x-as="date-preset" :size="$size" :variant="$variant" :attributes="$attributes"
    :preset="$preset" :value="$value">{{ $slot }}</x-ui::button>
