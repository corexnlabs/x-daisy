const FALSE_VALUES = new Set(['false', '0', 'null']);

/** Live attribute view of a host element. */
export class Attributes {
    constructor(el) {
        this.el = el;
    }

    has(name) {
        return this.el.hasAttribute(name);
    }

    get(name) {
        return this.has(name) ? this.el.getAttribute(name) : null;
    }

    boolean(name) {
        if (!this.has(name)) return false;
        return !FALSE_VALUES.has(String(this.get(name)).toLowerCase());
    }

    entries() {
        return [...this.el.attributes].map((attribute) => [attribute.name, attribute.value]);
    }
}
