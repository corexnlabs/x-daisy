import { Attributes } from './support/attributes.js';
import { normalizeName } from './registry.js';
import { AlpineScope } from './scope.js';

const hosts = new WeakMap();

export class Host {
    static for(el) {
        let host = hosts.get(el);
        if (!host || host.destroyed) {
            host = new Host(el);
            hosts.set(el, host);
        }
        return host;
    }

    static from(el) {
        const host = el ? hosts.get(el) : null;
        return host && !host.destroyed ? host : null;
    }

    constructor(el) {
        this.el = el;
        this.attrs = new Attributes(el);
        this.destroyed = false;
        this.booted = false;
        this.specs = [];
        this.attachments = new Map();
        this.scopes = new Map();
        this.hostScope = null;
        this.observer = null;
        this.mutating = 0;
    }

    configure(specs) {
        if (this.booted) throw new Error('x-as cannot reconfigure a booted host.');
        this.specs = specs;
    }

    boot() {
        if (this.destroyed || this.booted) return;
        this.booted = true;

        for (const spec of this.specs) {
            const instance = new spec.Class();
            instance._initialize({
                el: this.el,
                host: this,
                name: spec.name,
                namespace: spec.namespace,
                config: spec.config,
            });
            this.attachments.set(spec.name, instance);
        }

        for (const instance of this.attachments.values()) instance.setup();
        this.mountScopes();
        if (this.el.isConnected) {
            for (const instance of this.attachments.values()) instance.mount();
        }
        this.observe();
    }

    mountScopes() {
        const scoped = this.specs.filter((spec) => spec.scoped && this.attachments.has(spec.name));
        if (scoped.length === 0) return;

        this.hostScope = new AlpineScope(this.el, '$host').mount(this.attrs);
        for (const spec of scoped) {
            const instance = this.attachments.get(spec.name);
            const scope = new AlpineScope(this.el, spec.namespace, instance).mount(this.attrs);
            this.scopes.set(instance, scope);
        }
    }

    observe() {
        if (this.observer || typeof MutationObserver === 'undefined') return;

        this.observer = new MutationObserver((records) => {
            if (this.mutating > 0) return;
            for (const record of records) {
                if (record.type !== 'attributes') continue;
                const name = record.attributeName;
                const value = this.el.getAttribute(name);
                this.hostScope?.attributeChanged(name, value);
                for (const scope of this.scopes.values()) scope.attributeChanged(name, value);
                for (const instance of this.attachments.values()) {
                    instance.attributeChanged?.(name, record.oldValue, value);
                }
            }
        });
        this.observer.observe(this.el, {
            attributes: true,
            attributeOldValue: true,
        });
    }

    mutate(callback) {
        this.mutating += 1;
        try {
            callback(this.el);
        } finally {
            this.observer?.takeRecords();
            this.mutating -= 1;
        }
    }

    mutateHost(callback) {
        this.mutate(callback);
    }

    component(name) {
        return this.attachments.get(normalizeName(name)) ?? null;
    }

    componentFor(name) {
        return this.component(name);
    }

    closest(name) {
        const normalized = normalizeName(name);
        let node = this.el.parentElement;
        while (node) {
            const found = Host.from(node)?.component(normalized);
            if (found) return found;
            node = node.parentElement;
        }
        return null;
    }

    destroy() {
        if (this.destroyed) return;
        this.destroyed = true;
        this.observer?.disconnect();
        this.observer = null;

        for (const instance of [...this.attachments.values()].reverse()) {
            instance._cleanup();
            instance.destroy();
        }
        for (const scope of this.scopes.values()) scope.destroy();
        this.hostScope?.destroy();
        this.scopes.clear();
        this.attachments.clear();
        this.hostScope = null;
        hosts.delete(this.el);
    }
}
