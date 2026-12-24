/** Composite controls publish their own value through the Alpine/Livewire host model. */
export function watchHostModel(component, update) {
    const element = component.el;
    if (!element._x_model) return;
    element._x_removeModelListeners?.default?.();
    component.onCleanup(globalThis.Alpine.watch(() => element._x_model?.get(), (value) => {
        if (!component.host.destroyed) update(value);
    }));
}

export function publishValue(element, value) {
    element._x_model?.set(value);
    for (const type of ['input', 'change']) {
        element.dispatchEvent(new CustomEvent(type, { bubbles: true, detail: value }));
    }
}
