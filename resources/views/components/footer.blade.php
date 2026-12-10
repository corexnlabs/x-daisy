@props(['direction' => 'vertical', 'center' => false])

<footer {{ $attributes->class([
    'footer', $direction === 'horizontal' ? 'footer-horizontal' : 'footer-vertical',
    'footer-center' => filter_var($center, FILTER_VALIDATE_BOOLEAN),
]) }}>
    {{ $slot }}
</footer>
