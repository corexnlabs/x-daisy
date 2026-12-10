@props(['size' => null, 'direction' => 'vertical'])

@php
    // DaisyUI sizes descendant rows. Give a nested menu's own size priority
    // over an enclosing menu, while keeping native details submenus in scope.
    $hasSizeClass = preg_match('/(?:^|\s)(?:\S+:)?menu-(?:xs|sm|md|lg|xl)(?:\s|$)/', (string) $attributes->get('class', ''));
    $nestedSizeClass = $hasSizeClass ? null : match ($size) {
        'xs' => '[@scope_(.menu_.menu)_to_(:scope_.menu)]:[:scope&]:menu-xs',
        'sm' => '[@scope_(.menu_.menu)_to_(:scope_.menu)]:[:scope&]:menu-sm',
        'md' => '[@scope_(.menu_.menu)_to_(:scope_.menu)]:[:scope&]:menu-md',
        'lg' => '[@scope_(.menu_.menu)_to_(:scope_.menu)]:[:scope&]:menu-lg',
        'xl' => '[@scope_(.menu_.menu)_to_(:scope_.menu)]:[:scope&]:menu-xl',
        default => null,
    };
@endphp

<ul {{ $attributes->class([
    'menu',
    'menu-xs' => $size === 'xs',
    'menu-sm' => $size === 'sm',
    'menu-md' => $size === 'md',
    'menu-lg' => $size === 'lg',
    'menu-xl' => $size === 'xl',
    $nestedSizeClass,
    'menu-horizontal' => $direction === 'horizontal',
]) }}>
    {{ $slot }}
</ul>
