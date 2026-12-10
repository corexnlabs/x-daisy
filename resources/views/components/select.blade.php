@props([
    'color' => null,
    'variant' => null,
    'size' => null,
    'label' => null,
    'labelEnd' => null,
    'description' => null,
    'descriptionEnd' => null,
    'placeholder' => null,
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
        'placeholder' => $placeholder ?? null,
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

    $labelSlot = $label instanceof ComponentSlot ? $label : null;
    $labelText = $labelSlot ? null : $text($label);
    $labelEndSlot = $labelEnd instanceof ComponentSlot ? $labelEnd : null;
    $labelEndText = $labelEndSlot ? null : $text($labelEnd);
    $descriptionSlot = $description instanceof ComponentSlot ? $description : null;
    $descriptionText = $descriptionSlot ? null : $text($description);
    $descriptionEndSlot = $descriptionEnd instanceof ComponentSlot ? $descriptionEnd : null;
    $descriptionEndText = $descriptionEndSlot ? null : $text($descriptionEnd);
    $placeholderText = $text($promoted['placeholder']);
    $hasLabel = $labelSlot || $labelText !== null || $labelEndSlot || $labelEndText !== null;
    $hasDescription = $descriptionSlot || $descriptionText !== null || $descriptionEndSlot || $descriptionEndText !== null;
    $reactive = true;
    $errorText = null;
    $controlClasses = array_merge(
        Modifiers::select($text($promoted['color']), $text($promoted['variant']), $text($promoted['size'])),
        ['w-full'],
    );

    if (filter_var($attributes->get('validator'), FILTER_VALIDATE_BOOLEAN)) {
        $controlClasses[] = 'validator';
    }
    $attributes = $attributes->except('validator');

    $labelAttributes = Attributes::prefixed($attributes, 'label');
    $labelEndAttributes = Attributes::prefixed($attributes, 'label-end');
    $descriptionAttributes = Attributes::prefixed($attributes, 'description');
    $descriptionEndAttributes = Attributes::prefixed($attributes, 'description-end');
    $attributes = Attributes::exceptPrefixed($attributes, 'label', 'label-end', 'description', 'description-end');
    [$hostAttributes, $controlAttributes] = Attributes::partition($attributes);
@endphp

<fieldset x-as="input" {{ $hostAttributes->class('fieldset w-full') }}>
    @include('x-ui::partials.field-legend')

    <select {{ $controlAttributes->class(implode(' ', $controlClasses)) }} :class="{ 'select-error': $input.invalid }">
        @if ($placeholderText !== null)
            <option value="" disabled selected>{{ $placeholderText }}</option>
        @endif
        {{ $slot }}
    </select>

    @isset($validationHint)
        <x-ui::validator-hint :attributes="$validationHint->attributes">{{ $validationHint }}</x-ui::validator-hint>
    @endisset

    @include('x-ui::partials.field-support')
</fieldset>
