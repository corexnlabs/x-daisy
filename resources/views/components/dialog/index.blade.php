<div x-as="dialog" {{ $attributes }}>
    {{ $trigger ?? '' }}
    <dialog x-as="dialog-panel" class="daisy-modal" wire:ignore.self>
        <div data-ui-dialog-box class="daisy-modal-box">
            {{ $slot }}
        </div>
        <button type="button" class="daisy-modal-backdrop cursor-pointer"
            x-on:click="String($dialog.dismiss ?? '').toLowerCase() !== 'manual' && $dialog.close()">close</button>
    </dialog>
</div>
