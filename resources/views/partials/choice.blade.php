@php
    use Illuminate\View\ComponentSlot;
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Modifiers;

    $attributes ??= new Illuminate\View\ComponentAttributeBag;

    [$promoted, $attributes] = Attributes::promote($attributes, [
        'color' => $color ?? null,
        'size' => $size ?? null,
        'label' => $label ?? null,
        'description' => $description ?? null,
        'error' => $error ?? null,
    ]);

    $text = function (mixed $value): ?string {
        if ($value instanceof ComponentSlot || $value === null || $value === false || $value === '') {
            return null;
        }

        return (string) $value;
    };

    $label = $promoted['label'];
    $description = $promoted['description'];
    $error = $promoted['error'];

    $labelSlot = $label instanceof ComponentSlot ? $label : null;
    $labelText = $labelSlot ? null : $text($label);
    $descriptionSlot = $description instanceof ComponentSlot ? $description : null;
    $descriptionText = $descriptionSlot ? null : $text($description);
    $errorText = is_string($error) && trim($error) !== '' ? trim($error) : null;
    $hasLabel = $labelSlot || $labelText !== null;
    $resolvedColor = $errorText !== null ? 'error' : $text($promoted['color']);
    $controlClasses = Modifiers::{$control}($resolvedColor, $text($promoted['size']));

    if (filter_var($attributes->get('validator'), FILTER_VALIDATE_BOOLEAN)) {
        $controlClasses[] = 'daisy-validator';
    }
    $attributes = $attributes->except('validator');

    $labelAttributes = Attributes::prefixed($attributes, 'label');
    $descriptionAttributes = Attributes::prefixed($attributes, 'description');
    $attributes = Attributes::exceptPrefixed($attributes, 'label', 'description');
@endphp

<div class="grid gap-1">
    @if ($hasLabel)
        <label @class(['daisy-label cursor-pointer justify-start gap-2', 'daisy-validator' => in_array('daisy-validator', $controlClasses, true)])>
            <input type="{{ $type }}" {{ $attributes->class(implode(' ', $controlClasses)) }} />
            @if ($labelSlot)
                {{ $labelSlot }}
            @else
                <span {{ $labelAttributes }}>{{ $labelText }}</span>
            @endif
        </label>
    @else
        <input type="{{ $type }}" {{ $attributes->class(implode(' ', $controlClasses)) }} />
    @endif

    @isset($validationHint)
        <x-ui::validator-hint :attributes="$validationHint->attributes">{{ $validationHint }}</x-ui::validator-hint>
    @endisset

    @if ($errorText !== null)
        <p class="text-error">{{ $errorText }}</p>
    @elseif ($descriptionSlot)
        <div {{ $descriptionAttributes->class('daisy-label') }}>{{ $descriptionSlot }}</div>
    @elseif ($descriptionText !== null)
        <p {{ $descriptionAttributes->class('daisy-label') }}>{{ $descriptionText }}</p>
    @endif
</div>
