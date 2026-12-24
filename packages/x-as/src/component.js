/** Headless behavior attached with x-as. It never renders markup. */
export class Component {
    static attachable = true;
    static scoped = true;
    static defaultNamespace = null;

    _initialize({ el, host, name, namespace, config = {} }) {
        this.el = el;
        this.host = host;
        this.runtime = host;
        this.name = name;
        this.namespace = namespace;
        this.config = config;
        this.attrs = host.attrs;
        this._cleanups = [];
    }

    reactive(value) {
        return globalThis.Alpine.reactive(value);
    }

    owner(name) {
        return this.host.closest(name);
    }

    onCleanup(callback) {
        if (typeof callback === 'function') this._cleanups.push(callback);
        return callback;
    }

    listen(target, type, listener, options) {
        target.addEventListener(type, listener, options);
        this.onCleanup(() => target.removeEventListener(type, listener, options));
        return listener;
    }

    _cleanup() {
        for (const callback of this._cleanups.splice(0).reverse()) callback();
    }

    /** Deterministic state only. Do not touch the live document. */
    setup() {}

    /** Listeners and other connected effects. */
    mount() {}

    /** Members merged into this behavior's Alpine namespace. */
    mergeScope() {
        return {};
    }

    attributeChanged() {}

    destroy() {}
}
