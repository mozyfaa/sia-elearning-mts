import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { initializePageLoader } from '../../resources/js/page-loader.js';

function setup() {
    const listeners = {};
    const registrations = [];
    const timers = new Map();
    let nextTimer = 0;
    const loader = { hidden: true };
    const doc = {
        baseURI: 'https://example.test/',
        querySelector: (selector) => selector === '[data-page-loader]' ? loader : null,
        addEventListener: (type, listener) => { registrations.push(type); listeners[type] = listener; },
    };
    const win = {
        location: { origin: 'https://example.test', href: 'https://example.test/current' },
        addEventListener: (type, listener) => { registrations.push(`window:${type}`); listeners[type] = listener; },
        setTimeout: (callback, delay) => { const id = ++nextTimer; timers.set(id, { callback, delay }); return id; },
        clearTimeout: (id) => timers.delete(id),
    };
    initializePageLoader(doc, win);
    const flushPending = () => {
        for (const [id, timer] of timers) {
            if (timer.delay === 0) { timers.delete(id); timer.callback(); }
        }
    };
    const dispatch = async (type, event = {}) => { listeners[type](event); flushPending(); };
    return { loader, timers, dispatch, listeners, flushPending, doc, win, registrations };
}
function link(href, attrs = {}) {
    return {
        href: new URL(href, 'https://example.test/current').href,
        getAttribute: (name) => name === 'href' ? href : (attrs[name] ?? null),
        hasAttribute: (name) => Object.hasOwn(attrs, name),
        relList: { contains: (value) => (attrs.rel || '').split(' ').includes(value) },
        closest: (selector) => selector === 'a[href]' ? (attrs.noAnchor ? null : this) : null,
    };
}
function clickable(href, attrs = {}) {
    const anchor = link(href, attrs);
    anchor.closest = (selector) => selector === 'a[href]' ? anchor : (attrs.excluded ? anchor : null);
    return anchor;
}
function form(attrs = {}) {
    return {
        tagName: 'FORM',
        getAttribute: (name) => attrs[name] ?? null,
        hasAttribute: (name) => Object.hasOwn(attrs, name),
        closest: () => attrs.excluded ? {} : null,
    };
}
function click(target, options = {}) { return { target, button: 0, defaultPrevented: false, ...options }; }

test('same-tab internal navigation shows immediately, then pageshow and timeout hide it', async () => {
    const { loader, timers, dispatch } = setup();
    await dispatch('click', click(clickable('/profile')));
    assert.equal(loader.hidden, false);
    assert.equal([...timers.values()][0].delay, 12000);
    await dispatch('pageshow');
    assert.equal(loader.hidden, true);
    assert.equal(timers.size, 0);
    await dispatch('click', click(clickable('/next')));
    [...timers.values()][0].callback();
    assert.equal(loader.hidden, true);
});

test('excluded links and modified clicks never show the overlay', async () => {
    const { loader, dispatch } = setup();
    const cases = [
        click(clickable('/file', { excluded: true })), click(clickable('/file', { download: '' })),
        click(clickable('/page', { target: '_blank' })), click(clickable('/page', { rel: 'external' })),
        click(clickable('https://other.test/page')), click(clickable('mailto:test@example.test')),
        click(clickable('#section')), click(clickable('#')), click(clickable('/page'), { ctrlKey: true }),
        click(clickable('/page'), { metaKey: true }), click(clickable('/page'), { altKey: true }),
        click(clickable('/page'), { shiftKey: true }), click(clickable('/page'), { button: 1 }),
        click(clickable('/page'), { defaultPrevented: true }),
    ];
    for (const event of cases) { await dispatch('click', event); assert.equal(loader.hidden, true); }
});

test('a later listener cancelling the event prevents showing the loader', async () => {
    const { loader, listeners, flushPending } = setup();
    const event = click(clickable('/page'));
    listeners.click(event);
    event.defaultPrevented = true;
    flushPending();
    assert.equal(loader.hidden, true);
});

test('GET and explicitly opted-in login/logout forms only show for same-tab document navigation', async () => {
    const { loader, dispatch } = setup();
    for (const attrs of [{ method: 'GET', action: '/search' }, { method: 'POST', action: '/login', 'data-page-loader-submit': '' }]) {
        await dispatch('submit', { target: form(attrs), defaultPrevented: false });
        assert.equal(loader.hidden, false);
        await dispatch('pageshow');
    }
    for (const attrs of [{ method: 'POST', action: '/payment' }, { method: 'GET', target: '_blank' }, { method: 'GET', action: 'https://other.test/' }, { method: 'GET', excluded: true }, { method: 'dialog', 'data-page-loader-submit': '' }]) {
        await dispatch('submit', { target: form(attrs), defaultPrevented: false });
        assert.equal(loader.hidden, true);
    }
    await dispatch('submit', { target: form({ method: 'GET' }), defaultPrevented: true });
    assert.equal(loader.hidden, true);
});

test('submitter overrides determine method, target, action and opt-out', async () => {
    const { loader, dispatch } = setup();
    for (const attrs of [{ formtarget: '_blank' }, { formaction: 'https://other.test/' }, { formmethod: 'POST' }, { excluded: true }]) {
        await dispatch('submit', { target: form({ method: 'GET' }), submitter: form(attrs), defaultPrevented: false });
        assert.equal(loader.hidden, true);
    }
});


test('Alpine may disable a submit button after a valid submit without blocking the loader', async () => {
    const { loader, dispatch } = setup();
    const submitter = form({ disabled: '' });
    submitter.closest = (selector) => selector.includes('[disabled]') ? submitter : null;
    await dispatch('submit', { target: form({ method: 'POST', 'data-page-loader-submit': '' }), submitter, defaultPrevented: false });
    assert.equal(loader.hidden, false);
});

test('cancelled submit and pageshow before the deferred task do not leave the loader visible', () => {
    const { loader, listeners, flushPending, timers } = setup();
    const event = { target: form({ method: 'GET' }), defaultPrevented: false };
    listeners.submit(event);
    event.defaultPrevented = true;
    flushPending();
    assert.equal(loader.hidden, true);
    listeners.submit({ target: form({ method: 'GET' }), defaultPrevented: false });
    listeners.pageshow();
    flushPending();
    assert.equal(loader.hidden, true);
    assert.equal(timers.size, 0);
});

test('clicking a nested element finds its containing navigation link', async () => {
    const { loader, dispatch } = setup();
    const anchor = clickable('/profile');
    await dispatch('click', click({ closest: (selector) => selector === 'a[href]' ? anchor : null }));
    assert.equal(loader.hidden, false);
});


test('audited programmatic GET filters notify the loader before exactly one native submit', () => {
    const paths = [
        ['admin/classrooms/index', 1], ['admin/ppdb-quotas/index', 1],
        ['admin/spp/tariffs/index', 1], ['admin/spp/payments/index', 4],
        ['admin/spp/payments/create', 1], ['admin/spp/bills/index', 4],
        ['admin/students/index', 3],
    ];
    for (const [path, count] of paths) {
        const source = readFileSync(new URL(`../../resources/views/${path}.blade.php`, import.meta.url), 'utf8');
        const handlers = [...source.matchAll(/onchange="([^"]*this\.form\.submit\(\)[^"]*)"/g)];
        assert.equal(handlers.length, count, path);
        for (const [, handler] of handlers) {
            const { loader, listeners } = setup();
            let submissions = 0;
            const filter = form({ method: 'GET', action: '/filter' });
            filter.elements = { wave_id: { value: 'old' } };
            filter.dispatchEvent = (event) => {
                assert.equal(event.type, 'page-loader:submit');
                assert.equal(event.bubbles, true);
                assert.equal(submissions, 0);
                listeners[event.type]({ target: filter, defaultPrevented: false });
                return true;
            };
            filter.submit = () => {
                assert.equal(loader.hidden, false);
                submissions++;
            };
            new Function(handler).call({ form: filter });
            assert.equal(submissions, 1, path);
            if (path === 'admin/spp/tariffs/index') assert.equal(filter.elements.wave_id.value, '');
        }
    }
});

test('programmatic notification ignores non-GET, opted-out, external and new-tab forms', () => {
    const { loader, listeners } = setup();
    for (const attrs of [
        { method: 'POST' }, { method: 'GET', excluded: true },
        { method: 'GET', action: 'https://other.test/file' }, { method: 'GET', target: '_blank' },
    ]) {
        listeners['page-loader:submit']({ target: form(attrs), defaultPrevented: false });
        assert.equal(loader.hidden, true);
    }
    listeners['page-loader:submit']({ target: { tagName: 'INPUT' }, defaultPrevented: false });
    assert.equal(loader.hidden, true);
});

test('reinitializing a document does not register duplicate listeners', () => {
    const { doc, win, registrations } = setup();
    const original = [...registrations];
    initializePageLoader(doc, win);
    assert.deepEqual(registrations, original);
});


test('the loader starts hidden and DOMContentLoaded clears pending state', () => {
    const { loader, listeners, flushPending, timers } = setup();
    assert.equal(loader.hidden, true);
    listeners.click(click(clickable('/next')));
    listeners.DOMContentLoaded();
    flushPending();
    assert.equal(loader.hidden, true);
    assert.equal(timers.size, 0);
});


test('an audited filter still submits once when the page-loader module is unavailable', () => {
    const source = readFileSync(new URL('../../resources/views/admin/classrooms/index.blade.php', import.meta.url), 'utf8');
    const [, handler] = source.match(/onchange="([^"]*this\.form\.submit\(\)[^"]*)"/);
    let submissions = 0;
    const filter = {
        dispatchEvent: () => true,
        submit: () => { submissions++; },
    };
    new Function(handler).call({ form: filter });
    assert.equal(submissions, 1);
});

test('text nodes, disabled links, hash differences, base target and timer reset behave safely', async () => {
    const { loader, timers, dispatch, doc } = setup();

    // Text node fallback via parentElement shows loader for internal links.
    const anchor = clickable('/other#section');
    await dispatch('click', click({ parentElement: anchor }));
    assert.equal(loader.hidden, false);
    assert.equal(timers.size, 1);

    // Consecutive navigation replaces the active 12s timer instead of stacking timers.
    const firstTimerId = [...timers.keys()][0];
    await dispatch('click', click(clickable('/second')));
    assert.equal(timers.has(firstTimerId), false);
    assert.equal(timers.size, 1);
    await dispatch('pageshow');
    assert.equal(loader.hidden, true);

    // Same-page hash link (/current#section) and aria-disabled links do not trigger loader.
    await dispatch('click', click(clickable('/current#section')));
    assert.equal(loader.hidden, true);
    const disabledAnchor = clickable('/profile');
    disabledAnchor.closest = (selector) => selector === 'a[href]' || selector.includes('[aria-disabled="true"]') ? disabledAnchor : null;
    await dispatch('click', click(disabledAnchor));
    assert.equal(loader.hidden, true);

    // <base target="_blank"> prevents showing loader when link has no explicit target.
    const origQuery = doc.querySelector;
    doc.querySelector = (sel) => sel === 'base[target]' ? { getAttribute: () => '_blank' } : origQuery(sel);
    await dispatch('click', click(clickable('/profile')));
    assert.equal(loader.hidden, true);
});
