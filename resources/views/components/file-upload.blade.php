@props([
    'label' => null,
    'labelEnd' => null,
    'description' => null,
    'descriptionEnd' => null,
    'multiple' => false,
    'disabled' => false,
    'readonly' => false,
    'manual' => false,
])

@php
    use Illuminate\Support\Str;
    use Illuminate\View\ComponentSlot;
    use XDaisy\Support\Attributes;

    $attributes ??= new Illuminate\View\ComponentAttributeBag;

    [$promoted, $attributes] = Attributes::promote($attributes, [
        'label' => $label ?? null,
        'labelEnd' => $labelEnd ?? null,
        'description' => $description ?? null,
        'descriptionEnd' => $descriptionEnd ?? null,
        'multiple' => $multiple ?? false,
        'disabled' => $disabled ?? false,
        'readonly' => $readonly ?? false,
        'manual' => $manual ?? false,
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

    $filled = function (mixed $value): bool {
        return $value instanceof ComponentSlot && $value->isNotEmpty();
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
    $hasLabel = $labelSlot || $labelText !== null || $labelEndSlot || $labelEndText !== null;
    $hasDescription = $descriptionSlot || $descriptionText !== null || $descriptionEndSlot || $descriptionEndText !== null;
    $isMultiple = $flag($promoted['multiple']);
    $isDisabled = $flag($promoted['disabled']);
    $isReadonly = $flag($promoted['readonly']);
    $isManual = $flag($promoted['manual']);
    $dropzoneSlot = $filled($dropzone ?? null) ? $dropzone : null;
    $fileSlot = $filled($file ?? null) ? $file : null;
    $emptySlot = $filled($empty ?? null) ? $empty : null;
    $prependSlot = $filled($prepend ?? null) ? $prepend : null;
    $appendSlot = $filled($append ?? null) ? $append : null;
    $prompt = $isMultiple ? 'Drop files here' : 'Drop a file here';

    $labelAttributes = Attributes::prefixed($attributes, 'label');
    $labelEndAttributes = Attributes::prefixed($attributes, 'label-end');
    $descriptionAttributes = Attributes::prefixed($attributes, 'description');
    $descriptionEndAttributes = Attributes::prefixed($attributes, 'description-end');
    $attributes = Attributes::exceptPrefixed($attributes, 'label', 'label-end', 'description', 'description-end');
    [$hostAttributes, $controlAttributes] = Attributes::partition($attributes);
    $controlNames = ['name', 'required', 'form', 'capture', 'webkitdirectory'];
    $sharedNames = ['accept', 'disabled', 'readonly'];
    $hostAttributes = $hostAttributes->merge($controlAttributes->except($controlNames)->getAttributes());
    $controlAttributes = $controlAttributes->only([...$controlNames, ...$sharedNames]);

    $livewire = false;
    $wireModel = null;
    foreach (array_keys($hostAttributes->getAttributes()) as $key) {
        if ($key === 'wire:model' || str_starts_with((string) $key, 'wire:model.')) {
            $livewire = true;
            $wireModel = (string) $hostAttributes->get($key);
            break;
        }
    }
    if ($livewire) {
        $controlAttributes = $controlAttributes->except('name');
    }

    $id = $hostAttributes->get('id');
    if (! is_string($id) || $id === '') {
        $id = is_string($wireModel) && $wireModel !== ''
            ? 'file-upload-'.Str::slug($wireModel, '-')
            : 'file-upload-'.str_replace('-', '', (string) Str::uuid());
        $hostAttributes = $hostAttributes->merge(['id' => $id]);
    }
    $inputId = $id.'-input';
    $errorId = $id.'-error';
@endphp

<fieldset
    data-file-upload
    x-as="file-upload"
    wire:ignore
    wire:key="{{ $id }}"
    @if ($isMultiple) multiple @endif
    @if ($isDisabled) disabled @endif
    @if ($isReadonly) readonly @endif
    @if ($isManual) manual @endif
    {{ $hostAttributes->class(['daisy-fieldset', 'w-full']) }}
>
    @include('x-ui::partials.field-legend')

    <div class="grid gap-3">
        <label
            data-x-file-dropzone
            for="{{ $inputId }}"
            @class([
                'flex w-full cursor-pointer items-center gap-3 daisy-rounded-box border border-dashed border-base-300 bg-base-200 px-4 py-6 text-left',
                'pointer-events-none opacity-60' => $isDisabled,
            ])
            :class="{ 'border-primary bg-base-100': $fileUpload.dragging, 'border-error': $fileUpload.invalid }"
        >
            @if ($prependSlot)
                <span class="inline-flex shrink-0 items-center">{{ $prependSlot }}</span>
            @endif

            <span class="grid min-w-0 grow gap-1">
                @if ($dropzoneSlot)
                    {{ $dropzoneSlot }}
                @else
                    <span class="text-sm font-medium">{{ $prompt }}</span>
                    <span class="text-xs text-base-content/60">or browse</span>
                @endif
            </span>

            <span class="ms-auto inline-flex shrink-0 items-center text-base-content/70">
                @if ($appendSlot)
                    {{ $appendSlot }}
                @else
                    <x-ui::icon name="cloud-upload" />
                @endif
            </span>
        </label>

        <input
            id="{{ $inputId }}"
            type="file"
            x-as="file-control"
            class="sr-only"
            @if ($isMultiple) multiple @endif
            @if ($isDisabled) disabled @endif
            @if ($isReadonly) readonly @endif
            :aria-invalid="$fileUpload.invalid ? 'true' : 'false'"
            :aria-describedby="$fileUpload.invalid ? '{{ $errorId }}' : null"
            {{ $controlAttributes }}
        />

        <ul class="grid gap-2" x-show="$fileUpload.items.length" x-cloak wire:ignore>
            <template x-for="item in $fileUpload.items" :key="item.id">
                <li
                    data-file-row
                    class="flex items-center gap-3 daisy-rounded-box border border-base-300 bg-base-100 p-2"
                    :class="{ 'text-error': item.status === 'rejected' || item.status === 'error' }"
                    x-data="{ get $file() { return item } }"
                >
                    @if ($fileSlot)
                        {{ $fileSlot }}
                    @else
                        <img x-show="$file.previewUrl" :src="$file.previewUrl" alt="" class="size-12 daisy-rounded-box object-cover">
                        <span x-show="!$file.previewUrl" class="daisy-badge daisy-badge-soft daisy-badge-sm uppercase" x-text="$file.extension"></span>
                        <span class="grid min-w-0 grow gap-1">
                            <span class="truncate text-sm" x-text="$file.name"></span>
                            <span class="text-xs text-base-content/60" x-text="$file.sizeText"></span>
                            <progress class="daisy-progress daisy-progress-primary h-1 w-full" max="100" x-show="$file.status === 'uploading'" :value="$file.progress"></progress>
                            <span class="text-xs text-error" x-show="$file.errors.length" x-text="$file.errors[0]"></span>
                        </span>
                        <span class="inline-flex shrink-0 items-center gap-1">
                            <button type="button" class="daisy-btn daisy-btn-ghost daisy-btn-xs" x-show="$file.status === 'uploading'" @click="$file.cancel()">Cancel</button>
                            <button type="button" class="daisy-btn daisy-btn-ghost daisy-btn-xs" x-show="$file.status === 'error' || $file.status === 'cancelled'" @click="$file.retry()">Retry</button>
                            <button type="button" class="daisy-btn daisy-btn-ghost daisy-btn-xs" @click="$file.remove()">Remove</button>
                        </span>
                    @endif
                </li>
            </template>
        </ul>

        @if ($emptySlot)
            <div x-show="$fileUpload.count === 0" x-cloak>{{ $emptySlot }}</div>
        @endif
    </div>

    <div
        class="flex w-full items-center justify-between gap-2"
        @unless ($hasDescription) x-show="$fileUpload.invalid" x-cloak @endunless
    >
        <div>
            <p id="{{ $errorId }}" class="text-error" x-show="$fileUpload.invalid" x-cloak x-text="$fileUpload.validationMessage || 'Invalid'"></p>
            @if ($descriptionSlot)
                <div x-show="!$fileUpload.invalid" {{ $descriptionAttributes->class('daisy-label') }}>
                    {{ $descriptionSlot }}
                </div>
            @elseif ($descriptionText !== null)
                <p x-show="!$fileUpload.invalid" {{ $descriptionAttributes->class('daisy-label') }}>{{ $descriptionText }}</p>
            @endif
        </div>
        @if ($descriptionEndSlot)
            <div {{ $descriptionEndAttributes->class('daisy-label') }}>{{ $descriptionEndSlot }}</div>
        @elseif ($descriptionEndText !== null)
            <p {{ $descriptionEndAttributes->class('daisy-label') }}>{{ $descriptionEndText }}</p>
        @endif
    </div>
</fieldset>
