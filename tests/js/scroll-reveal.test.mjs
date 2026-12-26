import test from 'node:test';
import assert from 'node:assert/strict';
import { initScrollReveal } from '../../resources/js/scroll-reveal.js';

function createElement({ id = '', top = 1200, delay = null } = {}) {
    const attrs = new Map();
    if (delay !== null) attrs.set('data-reveal-delay', String(delay));
    const styles = new Map();
    const children = new Set();
    return {
        id,
        children,
        getAttribute(name) { return attrs.has(name) ? attrs.get(name) : null; },
        setAttribute(name, value) { attrs.set(name, String(value)); },
        getBoundingClientRect() { return { top, bottom: top + 120, left: 0, right: 300, width: 300, height: 120 }; },
        style: {
            setProperty(name, value) { styles.set(name, value); },
            getPropertyValue(name) { return styles.get(name) || ''; },
        },
        contains(other) { return children.has(other); },
        setTop(nextTop) { top = nextTop; },
    };
}

function createFixture({ elements = [], reducedMotion = false, hasObserver = true, hash = '', innerHeight = 800, scrollHeight = 2400 } = {}) {
    const classes = new Set();
    const listeners = new Map();
    const observed = [];
    const unobserved = [];
    let observerCallback = null;
    let observerOptions = null;
    let observerCreated = 0;

    const doc = {
        readyState: 'complete',
        location: { hash },
        documentElement: {
            clientHeight: innerHeight,
            scrollHeight,
            classList: {
                add(name) { classes.add(name); },
                contains(name) { return classes.has(name); },
            },
        },
        body: { scrollHeight },
        querySelectorAll(selector) { return selector === '[data-reveal]' ? elements : []; },
        getElementById(id) { return elements.find((el) => el.id === id) || null; },
    };

    const win = {
        innerHeight,
        scrollY: 0,
        location: { hash },
        matchMedia(query) {
            return { matches: query === '(prefers-reduced-motion: reduce)' ? reducedMotion : false };
        },
        addEventListener(type, fn) {
            if (!listeners.has(type)) listeners.set(type, []);
            listeners.get(type).push(fn);
        },
        removeEventListener(type, fn) {
            if (!listeners.has(type)) return;
            listeners.set(type, listeners.get(type).filter((item) => item !== fn));
        },
        dispatch(type, event = {}) {
            for (const fn of [...(listeners.get(type) || [])]) fn({ type, ...event });
        },
        listenerCount(type) { return (listeners.get(type) || []).length; },
    };

    if (hasObserver) {
        win.IntersectionObserver = class FakeIntersectionObserver {
            constructor(cb, options) {
                observerCreated++;
                observerCallback = cb;
                observerOptions = options;
            }
            observe(el) { observed.push(el); }
            unobserve(el) { unobserved.push(el); }
        };
    }

    initScrollReveal(doc, win);
    return {
        doc,
        win,
        classes,
        observed,
        unobserved,
        get observerCreated() { return observerCreated; },
        get observerOptions() { return observerOptions; },
        intersect(entries) { observerCallback?.(entries); },
    };
}

test('reveals below-the-fold elements on intersection and unobserves each once', () => {
    const above = createElement({ id: 'above', top: 100 });
    const below1 = createElement({ id: 'b1', top: 1100 });
    const below2 = createElement({ id: 'b2', top: 1500 });
    const fx = createFixture({ elements: [above, below1, below2] });

    assert.equal(fx.classes.has('js-reveal-ready'), true);
    assert.deepEqual(fx.observerOptions, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });
    assert.equal(above.getAttribute('data-reveal-state'), 'visible');
    assert.equal(below1.getAttribute('data-reveal-state'), null);
    assert.deepEqual(fx.observed, [below1, below2]);

    fx.intersect([
        { target: below1, isIntersecting: true, boundingClientRect: { top: 400 } },
        { target: below2, isIntersecting: false, boundingClientRect: { top: 1200 } },
    ]);
    assert.equal(below1.getAttribute('data-reveal-state'), 'visible');
    assert.equal(below2.getAttribute('data-reveal-state'), null);
    assert.deepEqual(fx.unobserved, [below1]);

    // Elements scrolled above the viewport are also revealed safely.
    fx.intersect([{ target: below2, isIntersecting: false, boundingClientRect: { top: -20 } }]);
    assert.equal(below2.getAttribute('data-reveal-state'), 'visible');
    assert.deepEqual(fx.unobserved, [below1, below2]);
    assert.equal(fx.win.listenerCount('scroll'), 0);
});

test('prefers-reduced-motion reveals all elements immediately without hiding or observing', () => {
    const a = createElement({ top: 1200, delay: 120 });
    const b = createElement({ top: 1800, delay: 180 });
    const fx = createFixture({ elements: [a, b], reducedMotion: true });

    assert.equal(a.getAttribute('data-reveal-state'), 'visible');
    assert.equal(b.getAttribute('data-reveal-state'), 'visible');
    assert.equal(fx.classes.has('js-reveal-ready'), false);
    assert.equal(fx.observerCreated, 0);
});

test('missing IntersectionObserver fallback reveals all elements immediately', () => {
    const a = createElement({ top: 1200 });
    const fx = createFixture({ elements: [a], hasObserver: false });

    assert.equal(a.getAttribute('data-reveal-state'), 'visible');
    assert.equal(fx.classes.has('js-reveal-ready'), false);
    assert.equal(fx.observerCreated, 0);
});

test('data-reveal-delay sets CSS variable safely and clamps at 240ms', () => {
    const e0 = createElement({ top: 1200, delay: 0 });
    const e60 = createElement({ top: 1200, delay: 60 });
    const eClamped = createElement({ top: 1200, delay: 999 });
    const eNeg = createElement({ top: 1200, delay: -50 });
    const eBad = createElement({ top: 1200, delay: 'invalid' });
    const eFloat = createElement({ top: 1200, delay: 120.6 });
    createFixture({ elements: [e0, e60, eClamped, eNeg, eBad, eFloat] });

    assert.equal(e0.style.getPropertyValue('--reveal-delay'), '');
    assert.equal(e60.style.getPropertyValue('--reveal-delay'), '60ms');
    assert.equal(eClamped.style.getPropertyValue('--reveal-delay'), '240ms');
    assert.equal(eNeg.style.getPropertyValue('--reveal-delay'), '');
    assert.equal(eBad.style.getPropertyValue('--reveal-delay'), '');
    assert.equal(eFloat.style.getPropertyValue('--reveal-delay'), '121ms');
});

test('hash reload, hashchange, BFCache pageshow, bottom scroll failsafe, and re-init behave safely', () => {
    const first = createElement({ id: 'top', top: 1200 });
    const target = createElement({ id: 'visi-misi', top: 1600 });
    const bottom = createElement({ id: 'footer-item', top: 2350 });
    const fx = createFixture({ elements: [first, target, bottom], hash: '#visi-misi' });

    assert.equal(target.getAttribute('data-reveal-state'), 'visible');
    assert.equal(first.getAttribute('data-reveal-state'), null);

    // Re-initializing the same document does not install duplicate observers/listeners.
    initScrollReveal(fx.doc, fx.win);
    assert.equal(fx.observerCreated, 1);

    // BFCache restore reveals all remaining elements.
    fx.win.dispatch('pageshow', { persisted: true });
    assert.equal(first.getAttribute('data-reveal-state'), 'visible');
    assert.equal(bottom.getAttribute('data-reveal-state'), 'visible');

    // Bottom scroll failsafe reveals small elements near the end.
    const late = createElement({ id: 'late', top: 2390 });
    const fx2 = createFixture({ elements: [late], innerHeight: 800, scrollHeight: 2400 });
    assert.equal(late.getAttribute('data-reveal-state'), null);
    fx2.win.scrollY = 1580;
    fx2.win.dispatch('scroll');
    assert.equal(late.getAttribute('data-reveal-state'), 'visible');
    assert.equal(fx2.win.listenerCount('scroll'), 0);

    // Pages with zero [data-reveal] do not add js-reveal-ready or create an observer.
    const fxEmpty = createFixture({ elements: [] });
    assert.equal(fxEmpty.classes.has('js-reveal-ready'), false);
    assert.equal(fxEmpty.observerCreated, 0);
});
