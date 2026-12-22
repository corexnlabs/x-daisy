@php
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Modifiers;

    $increasing = $action === 'increment';
    $content = $increasing ? ($increment ?? null) : ($decrement ?? null);
    $buttonAttributes = Attributes::withDefaultSize($part($action, $content), 'daisy-btn', $badgeSize ?? 'sm');
@endphp

<button type="button" disabled
    x-bind:disabled="!$input.{{ $increasing ? 'canIncrement' : 'canDecrement' }}"
    x-on:click="$input.{{ $action }}()"
    {{ $buttonAttributes->except(['type', 'disabled', 'size'])->class([
        'daisy-btn daisy-btn-square shrink-0',
        'daisy-btn-ghost' => ! preg_match('/(?:^|\s)daisy-btn-(outline|dash|soft|ghost|link|neutral|primary|secondary|accent|info|success|warning|error)\b/', (string) $buttonAttributes->get('class')),
        Modifiers::sizeClass('daisy-btn', $buttonAttributes->get('size')),
    ])->merge(['aria-label' => $increasing ? __('Increase') : __('Decrease')]) }}>
    @if ($content instanceof \Illuminate\View\ComponentSlot)
        {{ $content }}
    @elseif ($increasing)
        <x-ui::icon name="plus" />
    @else
        <x-ui::icon name="minus" />
    @endif
</button>
