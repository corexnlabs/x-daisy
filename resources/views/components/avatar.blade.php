@props([
    'src' => null,
    'alt' => '',
    'initials' => null,
    'size' => 'md',
    'status' => null,
])

@php
    use XDaisy\Support\Attributes;

    $contentAttributes = Attributes::prefixed($attributes, 'content');
    $imageAttributes = Attributes::prefixed($attributes, 'image')->except(['src', 'alt']);
    $attributes = Attributes::exceptPrefixed($attributes, 'content', 'image');

    $hasImage = $src !== null && $src !== '';
    $sizeClasses = match ($size) {
        'xs' => 'size-6 text-xs',
        'sm' => 'size-8 text-xs',
        'lg' => 'size-12 text-sm',
        'xl' => 'size-14 text-base',
        default => 'size-10 text-sm',
    };
@endphp

<div {{ $attributes->class([
    'daisy-avatar',
    'daisy-avatar-placeholder' => ! $hasImage,
    'daisy-avatar-online' => $status === 'online',
    'daisy-avatar-offline' => $status === 'offline',
]) }}>
    <div {{ $contentAttributes->class(['rounded-full', $sizeClasses, 'bg-neutral text-neutral-content' => ! $hasImage]) }}>
        @if ($hasImage)
            <img src="{{ $src }}" alt="{{ $alt }}" {{ $imageAttributes }}>
        @else
            <span @if ($alt !== '') aria-hidden="true" @endif>{{ $initials }}</span>
        @endif
    </div>

    @if (! $hasImage && $alt !== '')
        <span class="sr-only">{{ $alt }}</span>
    @endif
    @if ($status === 'online' || $status === 'offline')
        <span class="sr-only">{{ ucfirst($status) }}</span>
    @endif
</div>
