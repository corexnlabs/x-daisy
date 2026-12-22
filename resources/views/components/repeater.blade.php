@props([
    'name' => null,
    'label' => null,
    'value' => [],
    'fields' => [],
    'defaultRow' => [],
    'min' => 1,
    'max' => null,
    'rowKey' => null,
    'disabled' => false,
    'size' => null,
    'addLabel' => null,
])

@php
    use Illuminate\Support\Str;
    use XDaisy\Support\Attributes;

    $part = fn (string $prefix, mixed $content = null) => Attributes::part($attributes, $prefix, $content);
    $root = Attributes::exceptPrefixed($attributes, 'legend', 'rows', 'row', 'add', 'remove')->except(['x-as', 'disabled']);
    $columns = [];
    foreach ($fields as $field) {
        $key = $field['key'] ?? null;
        if (is_string($key) && $key !== '') {
            $columns[$key] = $field;
        }
    }

    if (! isset($row) && $columns === []) {
        $columns['value'] = ['label' => __('Value')];
    }

    $blank = array_replace(array_fill_keys(array_keys($columns), ''), $defaultRow);
    $defaults = array_map(fn ($entry) => (object) $entry, array_values($value));
    $addAttributes = Attributes::withDefaultSize($part('add', $add ?? null), 'daisy-btn', $size ?? 'sm');
    $removeAttributes = Attributes::withDefaultSize($part('remove', $remove ?? null), 'daisy-btn', $size ?? 'sm');
    if (! $removeAttributes->has('aria-label')) {
        $removeAttributes = $removeAttributes->merge([
            'x-bind:aria-label' => \Illuminate\Support\Js::from(__('Remove row :number')).".replace(':number', index + 1)",
        ]);
    }
@endphp

<fieldset x-as="repeater"
    data-repeater-value="{{ json_encode($defaults, JSON_INVALID_UTF8_SUBSTITUTE) }}"
    data-repeater-default="{{ json_encode((object) $blank, JSON_INVALID_UTF8_SUBSTITUTE) }}"
    data-repeater-min="{{ $min }}"
    @if ($max !== null) data-repeater-max="{{ $max }}" @endif
    @if ($name !== null) data-repeater-name="{{ $name }}" @endif
    @if ($rowKey !== null) data-repeater-row-key="{{ $rowKey }}" @endif
    @disabled(filter_var($disabled, FILTER_VALIDATE_BOOLEAN))
    {{ $root->class('grid min-w-0 gap-3') }}>
    @if ($label !== null)
        <legend {{ $part('legend', $label)->class('mb-2 text-sm font-medium') }}>{{ $label }}</legend>
    @endif
    <div data-repeater-rows {{ $part('rows')->except('data-repeater-rows')->class('grid min-w-0 gap-3') }}>
        <template x-for="(row, index) in $repeater.rows" x-bind:key="row.key">
            <div x-bind:data-repeater-row="row.key" {{ $part('row', $row ?? null)->class('flex min-w-0 items-end gap-2') }}>
                <div class="grid min-w-0 flex-1 gap-2 @container">
                    @isset($row)
                        {{ $row }}
                    @else
                        <div @class(['grid min-w-0 gap-2', '@sm:grid-cols-2' => count($columns) > 1])>
                            @foreach ($columns as $key => $field)
                                @php
                                    $component = ($field['type'] ?? null) === 'textarea' ? 'textarea' : 'input';
                                    $fieldId = '$repeater.fieldId(row.key, '.\Illuminate\Support\Js::from($key).')';
                                    $fieldBindings = new \Illuminate\View\ComponentAttributeBag([
                                        'native:x-bind:id' => $fieldId,
                                        'label:x-bind:for' => $fieldId,
                                        'error-message:x-bind:id' => $fieldId." + '-error'",
                                        'native:x-bind:name' => '$repeater.fieldName(index, '.\Illuminate\Support\Js::from($key).')',
                                        'x-model' => 'row.data['.\Illuminate\Support\Js::from($key).']',
                                        ...($component === 'input' ? ['type' => $field['type'] ?? 'text'] : []),
                                    ]);
                                @endphp
                                <x-dynamic-component :component="'x-ui::'.$component" :size="$size"
                                    :label="$field['label'] ?? Str::headline($key)"
                                    :placeholder="$field['placeholder'] ?? null" :required="(bool) ($field['required'] ?? false)"
                                    :attributes="$fieldBindings" />
                            @endforeach
                        </div>
                    @endisset
                </div>
                <x-ui::button type="button" variant="ghost" :icon="isset($remove) ? null : 'x'"
                    x-bind:disabled="!$repeater.canRemove" x-on:click="$repeater.remove(row.key)"
                    :attributes="$removeAttributes->except(['type', 'disabled', 'x-bind:disabled', 'x-on:click'])->class('shrink-0')">
                    {{ $remove ?? '' }}
                </x-ui::button>
            </div>
        </template>
    </div>
    <x-ui::button type="button" variant="outline" :icon="isset($add) ? null : 'plus'" data-repeater-add
        x-bind:disabled="!$repeater.canAdd" x-on:click="$repeater.add()"
        :attributes="$addAttributes->except(['type', 'disabled', 'x-bind:disabled', 'x-on:click'])->class('justify-self-start')">
        {{ $add ?? $addLabel ?? __('Add row') }}
    </x-ui::button>
</fieldset>
