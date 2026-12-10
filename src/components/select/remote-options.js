function integerAttribute(attributes, name, fallback) {
    const raw = attributes.get(name);
    const value = Number(raw);
    return /^\d+$/.test(raw ?? '') && Number.isSafeInteger(value) ? value : fallback;
}

function readOptions(payload) {
    if (!Array.isArray(payload)) throw new TypeError('Expected an array of options.');

    const seen = new Set();
    return payload.map((row) => {
        if (!row || typeof row !== 'object') throw new TypeError('Invalid option.');
        const { value, label, description = '', disabled = false } = row;
        const key = typeof value === 'string' || Number.isFinite(value) ? String(value) : '';
        if (!key.trim() || seen.has(key) || typeof label !== 'string' || !label.trim()
            || typeof description !== 'string' || typeof disabled !== 'boolean') {
            throw new TypeError('Invalid option.');
        }
        seen.add(key);
        return { value: key, label, description, disabled };
    });
}

/** Fetches data for the caller's option templates. */
export class RemoteOptions {
    constructor(select) {
        this.select = select;
        this.state = select.reactive({
            options: [],
            status: 'idle',
            minSearchLength: this.minimum(),
            retry: () => this.retry(),
        });
        this.controller = null;
        this.timer = null;
    }

    endpoint() {
        return this.select.attrs.get('endpoint')?.trim() ?? '';
    }

    minimum() {
        return integerAttribute(this.select.attrs, 'min-search-length', 0);
    }

    search() {
        const delay = integerAttribute(this.select.attrs, 'search-debounce', 250);
        this.refresh(Math.min(delay, 2_147_483_647));
    }

    refresh(delay = 0) {
        this.cancel();
        const endpoint = this.endpoint();
        this.state.minSearchLength = this.minimum();
        if (!endpoint || !this.select.state.open || this.select.isDisabled() || !this.select.el.isConnected) return;

        const query = this.select.query().trim();
        if (query.length < this.state.minSearchLength) {
            this.state.status = 'minimum';
            return;
        }

        this.state.status = 'loading';
        const controller = this.controller = new AbortController();
        const load = () => {
            this.timer = null;
            void this.load(endpoint, query, controller);
        };
        if (delay > 0) this.timer = setTimeout(load, delay);
        else load();
    }

    async load(endpoint, query, controller) {
        const { signal } = controller;
        try {
            const url = new URL(endpoint, this.select.el.ownerDocument.baseURI);
            if (url.protocol !== 'http:' && url.protocol !== 'https:') throw new TypeError('Expected an HTTP endpoint.');
            url.searchParams.set('q', query);
            const response = await fetch(url, { signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Unable to load options.');
            const options = readOptions(await response.json());
            if (signal.aborted) return;
            this.state.options = options;
            this.state.status = 'ready';
        } catch {
            if (!signal.aborted) this.state.status = 'error';
        } finally {
            if (this.controller === controller) this.controller = null;
        }
    }

    retry() {
        if (this.state.status === 'error') this.refresh();
    }

    cancel() {
        clearTimeout(this.timer);
        this.timer = null;
        this.controller?.abort();
        this.controller = null;
        if (this.state.options.length) this.state.options = [];
        this.state.status = 'idle';
    }
}
