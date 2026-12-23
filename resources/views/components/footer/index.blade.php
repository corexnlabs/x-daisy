@props(['direction' => 'vertical', 'center' => false])

<footer {{ $attributes->class([
    'daisy-footer', $direction === 'horizontal' ? 'daisy-footer-horizontal' : 'daisy-footer-vertical',
    'daisy-footer-center' => filter_var($center, FILTER_VALIDATE_BOOLEAN),
]) }}>
    {{ $slot }}
</footer>
