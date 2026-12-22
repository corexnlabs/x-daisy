@php
    use XDaisy\Support\Attributes;

    $titleAttributes = Attributes::prefixed($attributes, 'title');
    $contentAttributes = Attributes::prefixed($attributes, 'content');
    $attributes = Attributes::exceptPrefixed($attributes, 'title', 'content');

    if ($title !== null) {
        $titleAttributes = $title->attributes->merge($titleAttributes->getAttributes(), escape: false);
    }

    if ($groupName !== null) {
        $attributes = $attributes->except('name');
    }
@endphp

<details
    @if (filter_var($open, FILTER_VALIDATE_BOOLEAN)) open @endif
    @if ($groupName !== null) name="{{ $groupName }}" @endif
    {{ $attributes->class([
        'daisy-collapse',
        'daisy-collapse-arrow' => $variant === 'arrow',
        'daisy-collapse-plus' => $variant === 'plus',
    ]) }}
>
    @if ($title !== null)
        <summary {{ $titleAttributes->class('daisy-collapse-title') }}>{{ $title }}</summary>
    @endif
    <div {{ $contentAttributes->class('daisy-collapse-content') }}>
        {{ $slot }}
    </div>
</details>
