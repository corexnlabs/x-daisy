<div x-as="dialog" {{ $attributes }}>
    {{ $trigger ?? '' }}
    <dialog x-as="dialog-panel" class="modal">
        <div class="modal-box">
            {{ $slot }}
        </div>
        <form method="dialog" class="modal-backdrop">
            <button type="submit">close</button>
        </form>
    </dialog>
</div>
