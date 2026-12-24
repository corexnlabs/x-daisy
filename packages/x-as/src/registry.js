import { Component } from './component.js';

export function normalizeName(name) {
    return String(name ?? '')
        .trim()
        .replace(/([a-z0-9])([A-Z])/g, '$1-$2')
        .replace(/[\s_]+/g, '-')
        .replace(/-+/g, '-')
        .toLowerCase();
}

export class ComponentRegistry {
    constructor() {
        this._entries = new Map();
        this._namesByClass = new Map();
    }

    register(name, Class) {
        const normalized = normalizeName(name);
        if (!normalized) throw new Error('Component registration requires a non-empty name.');
        if (typeof Class !== 'function' || !(Class.prototype instanceof Component)) {
            throw new Error(`Component '${normalized}' must extend Component.`);
        }

        const existing = this._entries.get(normalized);
        if (existing) {
            if (existing === Class) return this;
            throw new Error(`Component '${normalized}' is already registered.`);
        }

        const existingName = this._namesByClass.get(Class);
        if (existingName && existingName !== normalized) {
            throw new Error(`Component class '${Class.name}' is already registered as '${existingName}'.`);
        }

        this._entries.set(normalized, Class);
        this._namesByClass.set(Class, normalized);
        return this;
    }

    get(name) {
        return this._entries.get(normalizeName(name)) ?? null;
    }

    has(name) {
        return this._entries.has(normalizeName(name));
    }

    ensure(name) {
        const normalized = normalizeName(name);
        const Class = this.get(normalized);
        if (!Class) throw new Error(`Component '${normalized || name}' is not registered.`);
        return { name: normalized, Class };
    }
}
