@if ($accessory instanceof \Illuminate\View\ComponentSlot)
    <div data-input-accessory {{ $part($region, $accessory)->class('inline-flex shrink-0 items-center') }}>{{ $accessory }}</div>
@else
    @if ($accessoryIcon instanceof \Illuminate\View\ComponentSlot)
        <span data-input-accessory
            {{ $accessoryIcon->attributes->merge($iconAttributes->getAttributes(), escape: false)->class('inline-flex shrink-0 items-center') }}>{{ $accessoryIcon }}</span>
    @elseif ($accessoryIcon)
        <x-ui::icon data-input-icon :name="$accessoryIcon" :attributes="$iconAttributes" />
    @endif
    @if ($accessoryBadge instanceof \Illuminate\View\ComponentSlot)
        <span data-input-accessory
            {{ $accessoryBadge->attributes->merge($badgeAttributes->getAttributes(), escape: false)->class('inline-flex shrink-0 items-center') }}>{{ $accessoryBadge }}</span>
    @elseif ($hasContent($accessoryBadge))
        <x-ui::badge :attributes="\XDaisy\Support\Attributes::withDefaultSize($badgeAttributes, 'daisy-badge', $badgeSize)">{{ $accessoryBadge }}</x-ui::badge>
    @endif
@endif
