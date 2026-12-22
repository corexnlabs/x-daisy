@props(['horizontal' => 'end', 'vertical' => 'bottom'])

<div {{ $attributes->class(['daisy-toast z-30', (['start' => 'daisy-toast-start', 'center' => 'daisy-toast-center', 'end' => 'daisy-toast-end'][$horizontal] ?? null), (['top' => 'daisy-toast-top', 'middle' => 'daisy-toast-middle', 'bottom' => 'daisy-toast-bottom'][$vertical] ?? null)]) }}>
    {{ $slot }}
</div>
