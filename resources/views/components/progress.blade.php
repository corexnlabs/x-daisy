@props([
    'color' => null,
    'radial' => false,
    'size' => '4rem',
    'thickness' => null,
])

@php
    use Illuminate\View\ComponentSlot;
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Modifiers;

    $attributes ??= new Illuminate\View\ComponentAttributeBag;

    [$promoted, $attributes] = Attributes::promote($attributes, [
        'color' => $color ?? null,
        'radial' => $radial ?? false,
        'size' => $size ?? '4rem',
        'thickness' => $thickness ?? null,
    ]);

    $text = function (mixed $value): ?string {
        if ($value instanceof ComponentSlot || $value === null || $value === false || $value === '') {
            return null;
        }

        return (string) $value;
    };

    $flag = function (mixed $value): bool {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    };

    $isRadial = $flag($promoted['radial']);
    $colorName = $text($promoted['color']);
    $sizeText = $text($promoted['size']) ?? '4rem';
    $thicknessText = $text($promoted['thickness']);

    if ($colorName !== null) {
        Modifiers::progress($colorName);
    }

    $classes = $isRadial
        ? array_values(array_filter(['daisy-radial-progress', $colorName !== null ? 'text-'.$colorName : null]))
        : Modifiers::progress($colorName);

    $stylePrefix = '--daisy-size: '.$sizeText.';';

    if ($thicknessText !== null) {
        $stylePrefix .= ' --daisy-thickness: '.$thicknessText.';';
    }
@endphp

@if ($isRadial)
    <div
        x-as="progress"
        role="progressbar"
        {{ $attributes->class(implode(' ', $classes)) }}
        :style="@js($stylePrefix) + '--daisy-value:' + ($progress.percentage ?? 0)"
        :aria-valuenow="$progress.percentage"
    >
        @if ($slot->isEmpty())
            <span x-text="$progress.determinate ? Math.round($progress.percentage) + '%' : '…'"></span>
        @else
            {{ $slot }}
        @endif
    </div>
@else
    <progress x-as="progress" {{ $attributes->class(implode(' ', $classes)) }}></progress>
@endif
