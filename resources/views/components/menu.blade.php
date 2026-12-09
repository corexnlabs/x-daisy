@props(['size' => null, 'direction' => 'vertical'])

<ul {{ $attributes->class([
    'menu',
    'menu-xs' => $size === 'xs',
    'menu-sm' => $size === 'sm',
    'menu-md' => $size === 'md',
    'menu-lg' => $size === 'lg',
    'menu-xl' => $size === 'xl',
    'menu-horizontal' => $direction === 'horizontal',
]) }}>
    {{ $slot }}
</ul>
