import { installDisplayMagic } from './display/alpine.js';
import { Host } from './host.js';
import { normalizeName } from './registry.js';
import { isPlainObject, camelCase } from './support/value.js';
import { Xas } from './xas.js';

const INSTALLED = Symbol.for('x-as.installed');
const IDENTIFIER = /^[$A-Z_a-z][$\w]*$/;
const HOST_NAMESPACE = '$host';
let autoInstallCleanup = null;

export function parseAttachmentSpec(expression, registry = Xas.components) {
    const value = String(expression ?? '').trim();
    const separator = value.indexOf(':');
    const rawName = separator === -1 ? value : value.slice(0, separator);
    const explicitNamespace = separator === -1 ? null : value.slice(separator + 1);

    if (!rawName) throw new Error('x-as requires a literal component name.');
    if (explicitNamespace !== null && !IDENTIFIER.test(explicitNamespace)) {
        throw new Error(`x-as namespace '${explicitNamespace}' must be a valid JavaScript identifier.`);
    }

    const descriptor = registry.ensure(rawName);
    const namespace = explicitNamespace
        ?? descriptor.Class.defaultNamespace
        ?? `$${camelCase(descriptor.name)}`;
    if (namespace === HOST_NAMESPACE) {
        throw new Error(`x-as namespace '${HOST_NAMESPACE}' is reserved for the host scope.`);
    }

    return { ...descriptor, namespace };
}

export function normalizeAttachmentSpec(value, registry = Xas.components, scopeOverride = null) {
    let entries;

    if (value === '' || value === null || value === undefined) {
        entries = [];
    } else if (typeof value === 'string') {
        entries = [[value, {}]];
    } else if (Array.isArray(value)) {
        entries = value.map((name) => {
            if (typeof name !== 'string' || !name.trim()) {
                throw new Error('x-as arrays must contain non-empty component specifications.');
            }
            return [name, {}];
        });
    } else if (isPlainObject(value)) {
        entries = Object.entries(value);
    } else {
        throw new Error('x-as must be a component name, an array of names, or an object of component configs.');
    }

    const names = new Set();
    const namespaces = new Set();
    const normalized = [];

    for (const [specification, config] of entries) {
        const descriptor = parseAttachmentSpec(specification, registry);
        if (!isPlainObject(config)) {
            throw new Error(`x-as component '${descriptor.name}' requires a plain configuration object.`);
        }
        if (names.has(descriptor.name)) {
            throw new Error(`x-as component '${descriptor.name}' cannot be attached more than once.`);
        }
        if (namespaces.has(descriptor.namespace)) {
            throw new Error(`x-as namespace '${descriptor.namespace}' is already in use.`);
        }

        names.add(descriptor.name);
        namespaces.add(descriptor.namespace);
        normalized.push({
            ...descriptor,
            config: Object.freeze({ ...config }),
            scoped: scopeOverride ?? descriptor.Class.scoped !== false,
        });
    }

    return normalized;
}

function evaluateAttachmentExpression(expression, evaluate) {
    const value = String(expression ?? '').trim();
    if (!value) return '';
    return value.startsWith('[') || value.startsWith('{') ? evaluate(value) : value;
}

function scopeOverrideFor(modifiers) {
    const supported = new Set(['scoped', 'unscoped']);
    const unknown = modifiers.filter((modifier) => !supported.has(modifier));
    if (unknown.length) throw new Error(`x-as does not support modifier '.${unknown[0]}'.`);
    if (modifiers.includes('scoped') && modifiers.includes('unscoped')) {
        throw new Error("x-as cannot use both '.scoped' and '.unscoped'.");
    }
    if (modifiers.includes('scoped')) return true;
    if (modifiers.includes('unscoped')) return false;
    return null;
}

/** Alpine plugin that installs headless x-as behaviors. */
export default function xas(Alpine) {
    if (Alpine[INSTALLED]) return;
    Alpine[INSTALLED] = true;
    installDisplayMagic(Alpine);
    Alpine.addRootSelector(() => '[x-as]');

    const callback = (el, { expression, modifiers }, { evaluate, cleanup }) => {
        const host = Host.for(el);
        const scopeOverride = scopeOverrideFor(modifiers);
        const value = evaluateAttachmentExpression(expression, evaluate);
        host.configure(normalizeAttachmentSpec(value, Xas.components, scopeOverride));
        cleanup(() => host.destroy());
        host.boot();
    };

    Alpine.directive('as', Alpine.skipDuringClone ? Alpine.skipDuringClone(callback) : callback)
        .before('bind');
}

export function install() {
    const Alpine = globalThis.Alpine;
    if (!Alpine) throw new Error('x-as install() requires globalThis.Alpine.');
    if (Alpine[INSTALLED]) return false;
    Alpine.plugin(xas);
    return true;
}

export function autoInstall() {
    if (globalThis.Alpine) install();

    if (typeof document === 'undefined') return () => {};
    if (autoInstallCleanup) return autoInstallCleanup;

    const onInit = () => install();
    document.addEventListener('alpine:init', onInit);
    autoInstallCleanup = () => {
        document.removeEventListener('alpine:init', onInit);
        autoInstallCleanup = null;
    };
    return autoInstallCleanup;
}

export { normalizeName };
