@php use XDaisy\Support\Modifiers; @endphp

<template x-for="tag in $input.value" x-bind:key="tag">
    <span {{ $part('chip')->except('size')->class([
        'daisy-badge daisy-badge-neutral daisy-badge-soft max-w-full min-w-0 h-auto py-0.5',
        Modifiers::sizeClass('daisy-badge', $part('chip')->get('size') ?: ($badgeSize ?? 'sm')),
    ]) }}>
        <span class="min-w-0 whitespace-normal [overflow-wrap:anywhere]" x-text="tag"></span>
        <button type="button" disabled x-bind:disabled="!$input.writable" x-on:click="$input.remove(tag, true)"
            x-bind:aria-label="@js(__('Remove :tag')).replace(':tag', tag)"
            {{ $part('remove', $remove ?? null)->except(['type', 'disabled', 'x-bind:aria-label'])->class('daisy-btn daisy-btn-ghost daisy-btn-circle daisy-btn-xs size-5 min-h-0 shrink-0 p-0 disabled:opacity-50') }}>
            @isset($remove)
                {{ $remove }}
            @else
                <x-ui::icon name="x" class="size-3" />
            @endisset
        </button>
        @if ($tagsName)
            <input type="hidden" name="{{ $tagsName }}" x-bind:value="tag"
                @if ($tagsForm) form="{{ $tagsForm }}" @endif
                @disabled($tagsDisabled) x-bind:disabled="$input.disabled">
        @endif
    </span>
</template>
