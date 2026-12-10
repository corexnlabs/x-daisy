<div x-as="dialog" {{ $attributes }}>
    {{ $trigger ?? '' }}
    <dialog x-as="dialog-panel" class="modal" wire:ignore.self>
        <div class="modal-box">
            {{ $slot }}
        </div>
        <button type="button" class="modal-backdrop cursor-pointer"
            x-on:click="String($dialog.dismiss ?? '').toLowerCase() !== 'manual' && $dialog.close()">close</button>
    </dialog>
</div>
