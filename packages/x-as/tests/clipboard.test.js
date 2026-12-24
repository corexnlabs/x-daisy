import Alpine from 'alpinejs';
import { afterEach, beforeAll, expect, it, vi } from 'vitest';
import xas from '../src/index.js';

function mount(source = 'first') {
    document.body.innerHTML = '<div x-as="clipboard"><button data-clipboard-trigger>Copy</button><span hidden data-clipboard-source></span></div>';
    const root = document.body.firstElementChild;
    root.lastElementChild.textContent = source;
    Alpine.initTree(root);
    return root;
}

function status(root) {
    return Alpine.evaluate(root, '$clipboard.status');
}

function useClipboard(writeText) {
    vi.spyOn(document.defaultView.navigator.clipboard, 'writeText').mockImplementation(writeText);
}

beforeAll(() => {
    globalThis.Alpine = Alpine;
    Alpine.plugin(xas);
});

afterEach(() => {
    Alpine.destroyTree(document.body);
    document.body.replaceChildren();
    vi.useRealTimers();
    vi.restoreAllMocks();

});

it('copies the current authored text after source replacement and changes no nodes', async () => {
    const write = vi.fn().mockResolvedValue(undefined);
    useClipboard(write);
    const root = mount('{\r\n  "flag": true\r\n}');
    const button = root.firstElementChild;
    button.click();
    await Promise.resolve();
    expect(status(root)).toBe('copied');
    expect(write).toHaveBeenLastCalledWith('{\r\n  "flag": true\r\n}');

    const replacement = root.lastElementChild.cloneNode();
    replacement.textContent = 'second';
    root.lastElementChild.replaceWith(replacement);
    const records = [];
    const observer = new MutationObserver((mutations) => records.push(...mutations));
    observer.observe(root, { subtree: true, childList: true });

    await Alpine.evaluate(root, '$clipboard').copy();
    records.push(...observer.takeRecords());
    observer.disconnect();

    expect(write).toHaveBeenLastCalledWith('second');
    expect(Array.from(root.children)).toEqual([button, replacement]);
    expect(records).toEqual([]);
});

it('reports rejected clipboard requests and clears the feedback', async () => {
    vi.useFakeTimers();
    useClipboard(vi.fn().mockRejectedValue(new Error('Permission denied')));
    const root = mount();

    expect(await Alpine.evaluate(root, '$clipboard').copy()).toBe(false);
    expect(status(root)).toBe('failed');
    await vi.advanceTimersByTimeAsync(2500);
    expect(status(root)).toBe('idle');
});

it('drops pending results and timers when the viewer is removed and remounted', async () => {
    vi.useFakeTimers();
    let finish;
    const write = vi.fn().mockImplementationOnce(() => new Promise((resolve) => { finish = resolve; })).mockResolvedValue(undefined);
    useClipboard(write);
    const root = mount();
    const pending = Alpine.evaluate(root, '$clipboard').copy();
    expect(status(root)).toBe('copying');

    Alpine.destroyTree(root);
    const replacement = mount('after remount');
    finish();
    expect(await pending).toBe(false);
    expect(status(replacement)).toBe('idle');

    expect(await Alpine.evaluate(replacement, '$clipboard').copy()).toBe(true);
    expect(write).toHaveBeenLastCalledWith('after remount');
    expect(vi.getTimerCount()).toBe(1);
    Alpine.destroyTree(replacement);
    expect(vi.getTimerCount()).toBe(0);
});
