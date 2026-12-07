<div x-as="input" {{ $attributes->class('grid gap-2') }}>
    <label class="input w-full max-w-xs">
        {{ $slot }}
        <button type="button" class="btn btn-ghost btn-xs" @click="$input.clear()" :disabled="$input.value === ''">Clear</button>
    </label>
    <p class="text-sm text-error" x-show="$input.invalid" x-cloak x-text="$input.errorMessage || 'Invalid'"></p>
</div>
