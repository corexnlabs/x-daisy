import Alpine from 'alpinejs';
import { afterEach, beforeAll, expect, it, vi } from 'vitest';
import xas from '../src/index.js';

const frame = () => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));

function viewport(rect = {}, css = 'overflow-x: auto; overflow-y: auto; direction: ltr') {
    const node = document.createElement('div');
    node.setAttribute('data-scroll-area-viewport', '');
    node.style = css;
    const values = {
        clientWidth: 200, clientHeight: 100, scrollWidth: 400, scrollHeight: 300,
        offsetLeft: 4, offsetTop: 6, clientLeft: 10, clientTop: 1, ...rect,
    };
    for (const [key, value] of Object.entries(values)) {
        Object.defineProperty(node, key, { value, writable: true });
    }
    return node;
}

function mount(pane) {
    document.body.innerHTML = '<div><div x-as="scroll-area"><span></span></div></div>';
    const root = document.body.firstElementChild;
    root.prepend(pane);
    const shadow = root.lastElementChild;
    Alpine.initTree(root);
    return { root, shadow };
}

function read(shadow, expression = '$scrollArea.edges') {
    return Alpine.evaluate(shadow, expression);
}

function scroll(pane, left, top) {
    pane.scrollLeft = left;
    pane.scrollTop = top;
    pane.dispatchEvent(new Event('scroll'));
    return frame();
}

beforeAll(() => {
    globalThis.Alpine = Alpine;
    Alpine.plugin(xas);
});

afterEach(() => {
    Alpine.destroyTree(document.body);
    document.body.replaceChildren();
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
});

it('tracks both axes and leaves authored elements in place', async () => {
    const pane = viewport();
    const { root, shadow } = mount(pane);
    const before = Array.from(root.children);
    await frame();
    expect(read(shadow)).toEqual({ top: false, right: true, bottom: true, left: false });
    expect(read(shadow, '$scrollArea.bounds')).toEqual({ top: '7px', left: '14px', width: '200px', height: '100px' });
    await scroll(pane, 100, 100);
    expect(read(shadow)).toEqual({ top: true, right: true, bottom: true, left: true });
    await scroll(pane, 201, 202);
    expect(read(shadow)).toEqual({ top: true, right: false, bottom: false, left: true });
    expect(Array.from(root.children)).toEqual(before);
    expect(shadow.childElementCount).toBe(1);
});

it('resolves RTL edges and ignores hidden axes', async () => {
    const pane = viewport({}, 'overflow-x: auto; overflow-y: hidden; direction: rtl');
    const { shadow } = mount(pane);
    await frame();
    expect(read(shadow)).toEqual({ top: false, right: false, bottom: false, left: true });
    await scroll(pane, -200, 80);
    expect(read(shadow)).toEqual({ top: false, right: true, bottom: false, left: false });
});

it('scrolls toward an available edge and restores focus when the control reaches it', async () => {
    const pane = viewport();
    pane.tabIndex = 0;
    const move = vi.spyOn(pane, 'scrollBy').mockImplementation(() => {});
    const { shadow } = mount(pane);
    shadow.innerHTML = '<button data-scroll-edge="bottom">Scroll down</button>';
    const button = shadow.firstElementChild;
    await frame();

    read(shadow, '$scrollArea.scroll("top")');
    expect(move).not.toHaveBeenCalled();
    read(shadow, '$scrollArea.scroll("bottom")');
    expect(move).toHaveBeenLastCalledWith({ left: 0, top: 80, behavior: 'smooth' });
    vi.spyOn(window, 'matchMedia').mockReturnValue({ matches: true });
    read(shadow, '$scrollArea.scroll("right")');
    expect(move).toHaveBeenLastCalledWith({ left: 160, top: 0, behavior: 'instant' });

    button.focus();
    expect(document.activeElement).toBe(button);
    await scroll(pane, 0, 200);
    expect(document.activeElement).toBe(pane);
});

it('updates on content and viewport changes and disconnects on cleanup', async () => {
    let resize;
    const disconnect = vi.fn();
    vi.stubGlobal('ResizeObserver', class {
        constructor(callback) { resize = callback; }
        observe() {}
        unobserve() {}
        disconnect() { disconnect(); }
    });
    const pane = viewport({ scrollWidth: 200, scrollHeight: 100 });
    const { shadow } = mount(pane);
    await frame();
    expect(read(shadow)).toEqual({ top: false, right: false, bottom: false, left: false });
    pane.scrollHeight = 180;
    pane.append('New content');
    await frame();
    expect(read(shadow, '$scrollArea.edges.bottom')).toBe(true);
    pane.clientHeight = 180;
    resize();
    await frame();
    expect(read(shadow, '$scrollArea.edges.bottom')).toBe(false);

    const replacement = viewport({ clientWidth: 170, scrollWidth: 200, scrollHeight: 100 });
    pane.replaceWith(replacement);
    await frame();
    expect(read(shadow, '$scrollArea.bounds.width')).toBe('170px');
    expect(read(shadow, '$scrollArea.edges.right')).toBe(true);

    const cancel = vi.spyOn(window, 'cancelAnimationFrame');
    replacement.dispatchEvent(new Event('scroll'));
    Alpine.destroyTree(shadow);
    expect(disconnect).toHaveBeenCalledOnce();
    expect(cancel).toHaveBeenCalledOnce();
});
