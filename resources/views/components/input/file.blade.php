@props([
    'color' => null,
    'variant' => null,
    'size' => null,
    'label' => null,
    'labelEnd' => null,
    'description' => null,
    'descriptionEnd' => null,
    'error' => null,
])

@php
    use Illuminate\View\ComponentSlot;
    use XDaisy\Support\Attributes;
    use XDaisy\Support\Modifiers;

    $attributes ??= new Illuminate\View\ComponentAttributeBag;

    [$promoted, $attributes] = Attributes::promote($attributes, [
        'color' => $color ?? null,
        'variant' => $variant ?? null,
        'size' => $size ?? null,
        'label' => $label ?? null,
        'labelEnd' => $labelEnd ?? null,
        'description' => $description ?? null,
        'descriptionEnd' => $descriptionEnd ?? null,
        'error' => $error ?? null,
    ]);

    $text = function (mixed $value): ?string {
        if ($value instanceof ComponentSlot || $value === null || $value === false || $value === '') {
            return null;
        }

        return (string) $value;
    };

    $label = $promoted['label'];
    $labelEnd = $promoted['labelEnd'];
    $description = $promoted['description'];
    $descriptionEnd = $promoted['descriptionEnd'];
    $error = $promoted['error'];

    $labelSlot = $label instanceof ComponentSlot ? $label : null;
    $labelText = $labelSlot ? null : $text($label);
    $labelEndSlot = $labelEnd instanceof ComponentSlot ? $labelEnd : null;
    $labelEndText = $labelEndSlot ? null : $text($labelEnd);
    $descriptionSlot = $description instanceof ComponentSlot ? $description : null;
    $descriptionText = $descriptionSlot ? null : $text($description);
    $descriptionEndSlot = $descriptionEnd instanceof ComponentSlot ? $descriptionEnd : null;
    $descriptionEndText = $descriptionEndSlot ? null : $text($descriptionEnd);
    $errorText = is_string($error) && trim($error) !== '' ? trim($error) : null;
    $hasLabel = $labelSlot || $labelText !== null || $labelEndSlot || $labelEndText !== null;
    $hasDescription = $descriptionSlot || $descriptionText !== null || $descriptionEndSlot || $descriptionEndText !== null;
    $reactive = false;
    $resolvedColor = $errorText !== null ? 'error' : $text($promoted['color']);
    $controlClasses = array_merge(
        Modifiers::file($resolvedColor, $text($promoted['variant']), $text($promoted['size'])),
        ['w-full'],
    );

    if (filter_var($attributes->get('validator'), FILTER_VALIDATE_BOOLEAN)) {
        $controlClasses[] = 'daisy-validator';
    }
    $attributes = $attributes->except('validator');

    $labelAttributes = Attributes::prefixed($attributes, 'label');
    $labelEndAttributes = Attributes::prefixed($attributes, 'label-end');
    $descriptionAttributes = Attributes::prefixed($attributes, 'description');
    $descriptionEndAttributes = Attributes::prefixed($attributes, 'description-end');
    $attributes = Attributes::exceptPrefixed($attributes, 'label', 'label-end', 'description', 'description-end');
@endphp

<fieldset class="daisy-fieldset w-full">
    @include('x-ui::partials.field-legend')

    <input type="file" {{ $attributes->class(implode(' ', $controlClasses)) }} />

    @isset($validationHint)
        <x-ui::validator-hint :attributes="$validationHint->attributes">{{ $validationHint }}</x-ui::validator-hint>
    @endisset

    @if ($hasDescription || $errorText !== null)
        @include('x-ui::partials.field-support')
    @endif
</fieldset>
