import test from 'node:test';
import assert from 'node:assert/strict';
import { initializeSidebarScroll } from '../../resources/js/sidebar-scroll.js';

function eventTarget() {
    const listeners = new Map();
    return {
        addEventListener(type, callback) {
            if (!listeners.has(type)) listeners.set(type, []);
            listeners.get(type).push(callback);
        },
        removeEventListener(type, callback) {
            listeners.set(type, (listeners.get(type) || []).filter((item) => item !== callback));
        },
        dispatch(type, event = {}) {
            for (const callback of listeners.get(type) || []) callback({ type, ...event });
        },
        count(type) { return (listeners.get(type) || []).length; },
    };
}

function setup({ initial, role = 'superadmin', user = '1', id = 'dashboard', desktop = true, missing = false, unavailable = false, height = 1300, client = 600, sharedValues } = {}) {
    const key = `sia:sidebar-scroll:v1:${role}:${user}:${id}`;
    const values = sharedValues ?? new Map();
    if (initial !== undefined) values.set(key, String(initial));
    let writes = 0;
    const storage = {
        getItem(name) { if (unavailable) throw new Error('SecurityError'); return values.get(name) ?? null; },
        setItem(name, value) { if (unavailable) throw new Error('SecurityError'); writes++; values.set(name, String(value)); },
    };
    const nav = Object.assign(eventTarget(), {
        dataset: { sidebarRole: role, sidebarUser: user, sidebarId: id },
        scrollTop: 0, scrollHeight: height, clientHeight: client,
        getBoundingClientRect: () => ({ width: 256, height: client }),
    });
    const doc = Object.assign(eventTarget(), {
        readyState: 'complete',
        querySelector(selector) { return selector === '[data-sidebar-scroll]' && !missing ? nav : null; },
    });
    const media = Object.assign(eventTarget(), { matches: desktop });
    let nextFrame = 0;
    const frames = new Map();
    const win = Object.assign(eventTarget(), {
        sessionStorage: storage,
        matchMedia(query) { assert.equal(query, '(min-width: 1024px)'); return media; },
        requestAnimationFrame(callback) { const frame = ++nextFrame; frames.set(frame, callback); return frame; },
        cancelAnimationFrame(frame) { frames.delete(frame); },
    });
    const flushFrames = () => {
        for (let count = 0; frames.size && count < 10; count++) {
            const current = [...frames.values()];
            frames.clear();
            for (const callback of current) callback();
        }
        assert.equal(frames.size, 0, 'frame callbacks should settle');
    };
    initializeSidebarScroll(doc, win);
    return { key, values, nav, doc, win, media, flushFrames, get writes() { return writes; } };
}

test('restores a saved desktop position and preserves it through a new document', () => {
    const first = setup({ initial: 480 });
    first.flushFrames();
    assert.equal(first.nav.scrollTop, 480);
    first.nav.dispatch('wheel');
    first.nav.scrollTop = 520;
    first.nav.dispatch('scroll');
    first.flushFrames();
    assert.equal(first.values.get(first.key), '520');
    const next = setup({ initial: first.values.get(first.key) });
    next.flushFrames();
    assert.equal(next.nav.scrollTop, 520);
});

test('rapid scrolling saves the latest value, including a pagehide before the frame runs', () => {
    const fixture = setup();
    fixture.flushFrames();
    fixture.nav.dispatch('wheel');
    fixture.nav.scrollTop = 100;
    fixture.nav.dispatch('scroll');
    fixture.nav.scrollTop = 350;
    fixture.nav.dispatch('scroll');
    fixture.win.dispatch('pagehide');
    fixture.flushFrames();
    assert.equal(fixture.values.get(fixture.key), '350');
    assert.ok(fixture.writes <= 2, 'rapid scroll events should not cause a write each');
});

test('initial zero cannot overwrite a saved value before restore', () => {
    const fixture = setup({ initial: 400 });
    fixture.nav.dispatch('scroll');
    fixture.flushFrames();
    assert.equal(fixture.values.get(fixture.key), '400');
    assert.equal(fixture.nav.scrollTop, 400);
});

test('invalid and negative stored values are ignored safely', () => {
    for (const value of ['invalid', 'NaN', 'Infinity', '-1', '']) {
        const fixture = setup({ initial: value });
        fixture.flushFrames();
        assert.equal(fixture.nav.scrollTop, 0, value);
    }
});

test('stored values exceeding available height are clamped', () => {
    const fixture = setup({ initial: 800, height: 900, client: 600 });
    fixture.flushFrames();
    assert.equal(fixture.nav.scrollTop, 300);
});

test('storage failures and missing sidebars are safe', () => {
    assert.doesNotThrow(() => {
        const fixture = setup({ unavailable: true });
        fixture.flushFrames();
        fixture.nav.dispatch('wheel');
        fixture.nav.scrollTop = 200;
        fixture.nav.dispatch('scroll');
        fixture.win.dispatch('pagehide');
        fixture.flushFrames();
    });
    assert.doesNotThrow(() => setup({ missing: true }).flushFrames());
});

test('storage keys isolate users, roles and sidebar instances', () => {
    const sharedValues = new Map();
    const a = setup({ user: '1', role: 'superadmin', id: 'dashboard', sharedValues });
    const b = setup({ user: '2', role: 'superadmin', id: 'dashboard', sharedValues });
    const c = setup({ user: '1', role: 'admin', id: 'dashboard', sharedValues });
    const d = setup({ user: '1', role: 'superadmin', id: 'other', sharedValues });
    assert.equal(new Set([a.key, b.key, c.key, d.key]).size, 4);
    for (const [index, fixture] of [a, b, c, d].entries()) {
        fixture.flushFrames();
        fixture.nav.dispatch('wheel');
        fixture.nav.scrollTop = 250 + index;
        fixture.nav.dispatch('scroll');
        fixture.flushFrames();
        assert.equal(fixture.values.get(fixture.key), String(250 + index));
    }
    for (const [index, key] of [a.key, b.key, c.key, d.key].entries()) assert.equal(sharedValues.get(key), String(250 + index));
});

test('mobile does not restore or replace desktop position', () => {
    const fixture = setup({ initial: 450, desktop: false });
    fixture.flushFrames();
    assert.equal(fixture.nav.scrollTop, 0);
    fixture.nav.dispatch('wheel');
    fixture.nav.scrollTop = 100;
    fixture.nav.dispatch('scroll');
    fixture.win.dispatch('pagehide');
    fixture.flushFrames();
    assert.equal(fixture.values.get(fixture.key), '450');
});

test('BFCache retains the browser-restored scroll without overwriting it from storage', () => {
    const fixture = setup({ initial: 200 });
    fixture.flushFrames();
    fixture.nav.scrollTop = 500;
    fixture.win.dispatch('pageshow', { persisted: true });
    fixture.flushFrames();
    assert.equal(fixture.nav.scrollTop, 500);
});

test('reinitializing does not install duplicate listeners', () => {
    const fixture = setup();
    const before = [fixture.nav.count('scroll'), fixture.win.count('pagehide'), fixture.win.count('pageshow')];
    initializeSidebarScroll(fixture.doc, fixture.win);
    assert.deepEqual([fixture.nav.count('scroll'), fixture.win.count('pagehide'), fixture.win.count('pageshow')], before);
    assert.equal(fixture.nav.count('scroll'), 1);
});

test('scroll events without user input, including resize clamping, do not replace a saved position', () => {
    const fixture = setup({ initial: 450 });
    fixture.flushFrames();
    fixture.nav.clientHeight = 1300;
    fixture.win.dispatch('resize');
    fixture.nav.scrollTop = 0;
    fixture.nav.dispatch('scroll');
    fixture.win.dispatch('pagehide');
    fixture.flushFrames();
    assert.equal(fixture.values.get(fixture.key), '450');
});

test('all supported user inputs enable saving and main document scroll does not', () => {
    for (const type of ['wheel', 'touchstart', 'pointerdown', 'keydown']) {
        const fixture = setup();
        fixture.flushFrames();
        fixture.doc.dispatch('scroll');
        assert.equal(fixture.values.has(fixture.key), false);
        fixture.nav.dispatch(type);
        fixture.nav.scrollTop = 240;
        fixture.nav.dispatch('scroll');
        fixture.flushFrames();
        assert.equal(fixture.values.get(fixture.key), '240', type);
    }
});

test('returning from mobile to desktop restores the desktop position', () => {
    const fixture = setup({ initial: 450, desktop: false });
    fixture.flushFrames();
    fixture.media.matches = true;
    fixture.win.dispatch('resize');
    assert.equal(fixture.nav.scrollTop, 450);
});

test('a late initial layout is measured again before the first animation frame', () => {
    const fixture = setup({ initial: 450, height: 600, client: 600 });
    assert.equal(fixture.nav.scrollTop, 0);
    fixture.nav.scrollHeight = 1300;
    fixture.flushFrames();
    assert.equal(fixture.nav.scrollTop, 450);
});
