@props(['heading' => null, 'value' => null, 'description' => null])

@php
    use Illuminate\View\ComponentSlot;
    use XDaisy\Support\Attributes;

    $parts = [
        'figure' => ['daisy-stat-figure', $figure ?? null],
        'heading' => ['daisy-stat-title', $heading],
        'value' => ['daisy-stat-value', $value instanceof ComponentSlot || $slot->isEmpty() ? $value : $slot],
        'description' => ['daisy-stat-desc', $description],
        'actions' => ['daisy-stat-actions', $actions ?? null],
    ];
@endphp

<div {{ Attributes::exceptPrefixed($attributes, ...array_keys($parts))->class('daisy-stat') }}>
    @foreach ($parts as $part => [$partClass, $content])
        @if ($content !== null && $content !== false && $content !== '')
            @php
                $partAttributes = Attributes::prefixed($attributes, $part);

                if ($content instanceof ComponentSlot) {
                    $partAttributes = $content->attributes->merge($partAttributes->getAttributes(), escape: false);
                }
            @endphp

            <div {{ $partAttributes->class($partClass) }}>{{ $content }}</div>
        @endif
    @endforeach
</div>
