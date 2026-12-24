import Alpine from 'alpinejs';
import { afterEach, beforeAll, describe, expect, it, vi } from 'vitest';
import xas from '../src/index.js';

function mount(markup) {
    document.body.innerHTML = markup;
    Alpine.initTree(document.body);
    return document.body.firstElementChild;
}

async function settle() {
    await Alpine.nextTick();
    await Promise.resolve();
}

function read(element, expression) {
    return Alpine.evaluate(element, expression);
}

function response(rows) {
    return { ok: true, json: async () => rows };
}

beforeAll(() => {
    globalThis.Alpine = Alpine;
    Alpine.plugin(xas);
});

afterEach(async () => {
    vi.useRealTimers();
    Alpine.destroyTree(document.body);
    document.body.replaceChildren();
    await settle();
});

describe('select endpoint options', () => {
    it('loads the initial empty query with the endpoint parameters intact', async () => {
        const fetch = vi.spyOn(globalThis, 'fetch').mockResolvedValue(response([{ value: 0, label: 'Zero' }]));
        const host = mount('<div x-as="select" endpoint="https://example.test/people?team=core"></div>');

        expect(fetch).not.toHaveBeenCalled();
        read(host, '$select.show()');
        await settle();

        const [url, options] = fetch.mock.calls[0];
        expect(String(url)).toBe('https://example.test/people?team=core&q=');
        expect(options.headers.Accept).toBe('application/json');
        expect(read(host, '$select.remote.options')).toEqual([
            { value: '0', label: 'Zero', description: '', disabled: false },
        ]);
    });

    it('honors the minimum query length and debounces the latest input', async () => {
        const fetch = vi.spyOn(globalThis, 'fetch').mockResolvedValue(response([]));
        const host = mount('<div x-as="select" endpoint="https://example.test/people" min-search-length="2"></div>');
        vi.useFakeTimers();

        read(host, '$select.show()');
        read(host, "$select.search('a')");
        expect(read(host, '$select.remote.status')).toBe('minimum');
        expect(fetch).not.toHaveBeenCalled();

        read(host, "$select.search('ad')");
        await vi.advanceTimersByTimeAsync(200);
        read(host, "$select.search(' ada ')");
        await vi.advanceTimersByTimeAsync(249);
        expect(fetch).not.toHaveBeenCalled();

        await vi.advanceTimersByTimeAsync(1);
        expect(fetch).toHaveBeenCalledTimes(1);
        expect(fetch.mock.calls[0][0].searchParams.get('q')).toBe('ada');
        expect(read(host, '$select.remote.status')).toBe('ready');
    });

    it('ignores a superseded response even when the request resolves after abort', async () => {
        let finishStale;
        const fetch = vi.spyOn(globalThis, 'fetch')
            .mockImplementationOnce(() => new Promise((resolve) => { finishStale = resolve; }))
            .mockResolvedValueOnce(response([{ value: 'grace', label: 'Grace Hopper' }]));
        const host = mount('<div x-as="select" endpoint="https://example.test/people" search-debounce="0"></div>');

        read(host, '$select.show()');
        read(host, "$select.search('grace')");
        await settle();
        finishStale(response([{ value: 'ada', label: 'Ada Lovelace' }]));
        await settle();

        expect(fetch.mock.calls[0][1].signal.aborted).toBe(true);
        expect(read(host, '$select.remote.options.map(option => option.value)')).toEqual(['grace']);
    });

    it('keeps form data intact through an HTTP failure, malformed options, and a retry', async () => {
        const fetch = vi.spyOn(globalThis, 'fetch')
            .mockResolvedValueOnce({ ok: false })
            .mockResolvedValueOnce(response([{ value: 'ada', label: 'Ada' }, { value: 'ada', label: 'Duplicate' }]))
            .mockResolvedValueOnce(response([]));
        const form = mount(`<form>
            <div x-as="select" value="ada" endpoint="https://example.test/people">
                <select x-as="select-control" name="person"><option value="ada">Ada</option></select>
            </div>
        </form>`);
        const host = form.firstElementChild;

        read(host, '$select.show()');
        await settle();
        expect(read(host, '$select.remote.status')).toBe('error');
        expect(new FormData(form).get('person')).toBe('ada');

        read(host, '$select.remote.retry()');
        await settle();
        expect(read(host, '$select.remote.status')).toBe('error');

        read(host, '$select.remote.retry()');
        await settle();
        expect(fetch).toHaveBeenCalledTimes(3);
        expect(read(host, '$select.remote.status')).toBe('ready');
        expect(read(host, '$select.value')).toBe('ada');
        expect(new FormData(form).get('person')).toBe('ada');
    });

    it.each(['close', 'disable', 'teardown'])('aborts pending work on %s', async (action) => {
        let finish;
        const fetch = vi.spyOn(globalThis, 'fetch').mockImplementation(() => new Promise((resolve) => { finish = resolve; }));
        const host = mount('<div x-as="select" endpoint="https://example.test/people"></div>');

        read(host, '$select.show()');
        const remote = read(host, '$select.remote');

        if (action === 'close') read(host, '$select.hide()');
        if (action === 'disable') host.setAttribute('disabled', '');
        if (action === 'teardown') Alpine.destroyTree(host);
        await settle();

        expect(fetch.mock.calls[0][1].signal.aborted).toBe(true);
        finish(response([{ value: 'ada', label: 'Ada Lovelace' }]));
        await settle();
        expect(remote.status).toBe('idle');
        expect(remote.options).toEqual([]);
    });

    it.each([false, true])('retains selected results when new options arrive (multiple = %s)', async (multiple) => {
        vi.spyOn(globalThis, 'fetch')
            .mockResolvedValueOnce(response([
                { value: 'ada', label: 'Ada Lovelace' },
                { value: 'grace', label: 'Grace Hopper' },
                { value: 'disabled', label: 'Unavailable', disabled: true },
            ]))
            .mockResolvedValueOnce(response([{ value: 'linus', label: 'Linus Torvalds' }]));
        const model = JSON.stringify(multiple ? ['ada'] : 'ada');
        const form = mount(`<form>
            <div x-data='{ person: ${model} }' x-model="person" x-as="select" ${multiple ? 'multiple' : ''}
                endpoint="https://example.test/people" search-debounce="0">
                <ul>
                    <template x-for="result in $select.remote.options" :key="result.value">
                        <li x-as="option" :data-x-option-value="result.value" :label="result.label" :disabled="result.disabled">
                            <button type="button" :disabled="$option.disabled"
                                x-text="result.label" @click="$option.toggle()"></button>
                        </li>
                    </template>
                </ul>
                <select x-as="select-control" name="person">
                    <template x-for="option in $select.formOptions" :key="option.value">
                        <option :value="option.value" :disabled="option.disabled" x-text="option.label"></option>
                    </template>
                </select>
            </div>
        </form>`);
        const host = form.firstElementChild;
        const changes = vi.fn();
        host.addEventListener('change', changes);
        read(host, '$select.show()');
        await settle();

        expect(read(host, '$select.selectedOption.label')).toBe('Ada Lovelace');
        host.querySelector('li[data-x-option-value="disabled"] button').click();
        expect(changes).not.toHaveBeenCalled();
        host.querySelector('li[data-x-option-value="grace"] button').click();
        read(host, "$select.search('linus')");
        await settle();

        const expected = multiple ? ['ada', 'grace'] : ['grace'];
        expect(read(host, '$select.values')).toEqual(expected);
        expect(read(host, '$select.options.map(option => option.value)')).toEqual(['linus']);
        const selected = [...form.querySelector('select').options].filter((option) => option.selected);
        expect(selected.map((option) => option.value)).toEqual(expected);
        expect(selected.at(-1).textContent).toBe('Grace Hopper');
        expect(changes).toHaveBeenCalledTimes(1);
    });
});
