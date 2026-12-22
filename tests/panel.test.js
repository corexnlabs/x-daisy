import Alpine from 'alpinejs';
import { afterEach, beforeAll, expect, it } from 'vitest';
import xas from '../src/index.js';

beforeAll(() => {
    globalThis.Alpine = Alpine;
    Alpine.plugin(xas);
});

afterEach(() => {
    Alpine.destroyTree(document.body);
    document.body.replaceChildren();
});

function mount() {
    document.body.innerHTML = `
        <button inert>Already inert</button>
        <main></main>
        <div x-as="panel" tabindex="-1">
            <button>Maximize</button>
            <div x-as="panel" collapsed tabindex="-1"></div>
        </div>`;
    Alpine.initTree(document.body);
    const [parent, child] = document.querySelectorAll('[x-as]');
    return [parent, child].map(el => Alpine.evaluate(el, '$panel'));
}

it('keeps state local and publishes one event per actual transition', () => {
    const [parent, child] = mount();
    const changes = [];
    parent.el.addEventListener('panelchange', event => changes.push(event.detail));
    expect(child.collapsed).toBe(true);
    child.collapse();
    child.toggleFullscreen();
    child.collapse();
    child.expand();
    child.enterFullscreen();
    expect(child.collapsed).toBe(false);
    child.exitFullscreen();
    expect(child.collapsed).toBe(true);
    child.toggleCollapse();
    child.collapse();
    expect(parent.collapsed).toBe(false);
    expect(changes).toEqual([
        { action: 'enterFullscreen', fullscreen: true, collapsed: false },
        { action: 'exitFullscreen', fullscreen: false, collapsed: true },
        { action: 'expand', fullscreen: false, collapsed: false },
        { action: 'collapse', fullscreen: false, collapsed: true },
    ]);
});

it('honors consumed Escape and dismisses one layer at a time', () => {
    const [parent, child] = mount();
    const button = parent.el.querySelector('button');
    button.focus();
    parent.enterFullscreen();
    child.enterFullscreen();
    const escape = () => child.el.dispatchEvent(new KeyboardEvent('keydown', {
        key: 'Escape', bubbles: true, cancelable: true,
    }));
    child.el.addEventListener('keydown', e => e.preventDefault(), { once: true });
    escape();
    expect(child.fullscreen).toBe(true);
    escape();
    expect(child.fullscreen).toBe(false);
    expect(parent.fullscreen).toBe(true);
    expect(document.documentElement.style.overflow).toBe('hidden');
    escape();
    expect(parent.fullscreen).toBe(false);
    expect(document.activeElement).toBe(button);
    expect(document.body.firstElementChild.hasAttribute('inert')).toBe(true);
});

it('releases the entire stack when the parent is removed', () => {
    const [parent, child] = mount();
    parent.enterFullscreen();
    child.enterFullscreen();
    Alpine.destroyTree(parent.el);
    expect(document.documentElement.style.overflow).toBe('');
    expect(document.querySelector('main').hasAttribute('inert')).toBe(false);
    expect(child.fullscreen).toBe(false);
});

it('reverses an active fold and leaves persistent controls outside the animation', async () => {
    const [panel] = mount();
    const body = document.createElement('div');
    body.setAttribute('data-panel-body', '');
    const persistent = document.createElement('footer');
    panel.el.append(body, persistent);
    const animations = [];
    panel.el.animate = body.animate = () => {
        const animation = {
            reverse() { this.reversed = true; },
            cancel() { this.cancelled = true; },
        };
        animations.push(animation);
        return animation;
    };
    panel.collapse();
    await Promise.resolve();
    expect(panel.contentHidden).toBe(false);
    expect(animations).toHaveLength(2);
    panel.expand();
    expect(animations.every(animation => animation.reversed)).toBe(true);
    animations[0].onfinish();
    expect(panel.collapsed).toBe(false);
    expect(animations.every(animation => animation.cancelled)).toBe(true);
    panel.collapse();
    await Promise.resolve();
    animations[2].onfinish();
    expect(panel.contentHidden).toBe(true);
});

function recordFullscreenMotion(panel) {
    panel.el.getBoundingClientRect = () => ({ top: 32, left: 48, width: 560, height: 320 });
    const motions = [];
    panel.el.animate = (frames) => {
        const motion = {
            frames,
            reverse() { this.reversed = true; },
            cancel() { this.cancelled = true; },
        };
        motions.push(motion);
        return motion;
    };
    return motions;
}

it('restores the original bounds before unlocking the page and publishing exit', () => {
    const [panel] = mount();
    const motions = recordFullscreenMotion(panel);
    const actions = [];
    panel.el.addEventListener('panelchange', event => actions.push(event.detail.action));
    panel.enterFullscreen();
    expect(motions[0].frames[0]).toMatchObject({ top: '32px', left: '48px', width: '560px', height: '320px' });
    motions[0].onfinish();
    panel.exitFullscreen();
    expect(motions[1].frames[1]).toEqual(motions[0].frames[0]);
    expect(document.documentElement.style.overflow).toBe('hidden');
    expect(actions).toEqual(['enterFullscreen']);
    motions[1].onfinish();
    expect(document.documentElement.style.overflow).toBe('');
    expect(actions).toEqual(['enterFullscreen', 'exitFullscreen']);
});

it('reverses an interrupted entrance and cancels animation on teardown', () => {
    const [panel] = mount();
    const motions = recordFullscreenMotion(panel);
    panel.enterFullscreen();
    panel.exitFullscreen();
    panel.exitFullscreen();
    expect(motions).toHaveLength(1);
    expect(motions[0].reversed).toBe(true);
    motions[0].onfinish();
    expect(panel.fullscreen).toBe(false);
    panel.enterFullscreen();
    Alpine.destroyTree(panel.el);
    expect(motions[1].cancelled).toBe(true);
    expect(motions[1].onfinish).toBeNull();
    expect(document.documentElement.style.overflow).toBe('');
});
