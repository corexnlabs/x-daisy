@props(['size' => null, 'direction' => 'vertical'])

@php
    // DaisyUI sizes descendant rows. Give a nested menu's own size priority
    // over an enclosing menu, while keeping native details submenus in scope.
    $hasSizeClass = preg_match('/(?:^|\s)(?:\S+:)?daisy-menu-(?:xs|sm|md|lg|xl)(?:\s|$)/', (string) $attributes->get('class', ''));
    $nestedSizeClass = $hasSizeClass ? null : match ($size) {
        'xs' => '[@scope_(.daisy-menu_.daisy-menu)_to_(:scope_.daisy-menu)]:[:scope&]:daisy-menu-xs',
        'sm' => '[@scope_(.daisy-menu_.daisy-menu)_to_(:scope_.daisy-menu)]:[:scope&]:daisy-menu-sm',
        'md' => '[@scope_(.daisy-menu_.daisy-menu)_to_(:scope_.daisy-menu)]:[:scope&]:daisy-menu-md',
        'lg' => '[@scope_(.daisy-menu_.daisy-menu)_to_(:scope_.daisy-menu)]:[:scope&]:daisy-menu-lg',
        'xl' => '[@scope_(.daisy-menu_.daisy-menu)_to_(:scope_.daisy-menu)]:[:scope&]:daisy-menu-xl',
        default => null,
    };
@endphp

<ul {{ $attributes->class([
    'daisy-menu',
    'daisy-menu-xs' => $size === 'xs',
    'daisy-menu-sm' => $size === 'sm',
    'daisy-menu-md' => $size === 'md',
    'daisy-menu-lg' => $size === 'lg',
    'daisy-menu-xl' => $size === 'xl',
    $nestedSizeClass,
    'daisy-menu-horizontal' => $direction === 'horizontal',
]) }}>
    {{ $slot }}
</ul>
