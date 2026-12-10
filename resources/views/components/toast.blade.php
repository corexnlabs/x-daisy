@props(['horizontal' => 'end', 'vertical' => 'bottom'])

<div {{ $attributes->class(['toast z-30', (['start' => 'toast-start', 'center' => 'toast-center', 'end' => 'toast-end'][$horizontal] ?? null), (['top' => 'toast-top', 'middle' => 'toast-middle', 'bottom' => 'toast-bottom'][$vertical] ?? null)]) }}>
    {{ $slot }}
</div>
