// Progressive fade-up reveal for public portal sections using native IntersectionObserver.
const initializedDocuments = new WeakSet();
const MAX_DELAY_MS = 240;

export function initScrollReveal(doc = document, win = window) {
    if (!doc || !win || initializedDocuments.has(doc)) return;
    const elements = [...doc.querySelectorAll('[data-reveal]')];
    if (elements.length === 0) return;
    initializedDocuments.add(doc);

    const reveal = (el) => {
        el.setAttribute('data-reveal-state', 'visible');
    };

    const reducedMotion = Boolean(win.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches);
    if (reducedMotion || typeof win.IntersectionObserver !== 'function') {
        elements.forEach(reveal);
        return;
    }

    for (const el of elements) {
        const raw = el.getAttribute?.('data-reveal-delay');
        if (raw === null || raw === undefined || String(raw).trim() === '') continue;
        const parsed = Number(raw);
        if (Number.isFinite(parsed) && parsed > 0) {
            const clamped = Math.min(MAX_DELAY_MS, Math.round(parsed));
            el.style?.setProperty('--reveal-delay', `${clamped}ms`);
        }
    }

    const revealHashTarget = () => {
        const hash = doc.location?.hash || win.location?.hash || '';
        if (!hash || hash.length <= 1) return;
        let id;
        try {
            id = decodeURIComponent(hash.slice(1));
        } catch {
            id = hash.slice(1);
        }
        const target = doc.getElementById?.(id);
        if (!target) return;
        for (const el of elements) {
            if (el === target || target.contains?.(el) || el.contains?.(target)) {
                reveal(el);
            }
        }
    };

    const revealVisibleOrPassed = (observer) => {
        const viewportHeight = win.innerHeight || doc.documentElement?.clientHeight || 0;
        let pendingCount = 0;
        for (const el of elements) {
            if (el.getAttribute('data-reveal-state') === 'visible') continue;
            const rect = el.getBoundingClientRect?.();
            if (rect && rect.top < viewportHeight) {
                reveal(el);
                observer?.unobserve(el);
            } else {
                pendingCount++;
            }
        }
        return pendingCount;
    };

    // Mark above-the-fold and hash-targeted elements visible before hiding the rest.
    revealHashTarget();
    revealVisibleOrPassed(null);
    doc.documentElement?.classList?.add('js-reveal-ready');

    let scrollHandler = null;
    const detachScrollFailsafe = () => {
        if (scrollHandler) {
            win.removeEventListener?.('scroll', scrollHandler);
            scrollHandler = null;
        }
    };

    const revealAll = (observer) => {
        for (const el of elements) {
            reveal(el);
            observer.unobserve(el);
        }
        detachScrollFailsafe();
    };

    const observer = new win.IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting || (entry.boundingClientRect && entry.boundingClientRect.top < 0)) {
                    reveal(entry.target);
                    observer.unobserve(entry.target);
                }
            }
            if (elements.every((el) => el.getAttribute('data-reveal-state') === 'visible')) {
                detachScrollFailsafe();
            }
        },
        { threshold: 0.08, rootMargin: '0px 0px -40px 0px' },
    );

    let unrevealed = 0;
    for (const el of elements) {
        if (el.getAttribute('data-reveal-state') !== 'visible') {
            observer.observe(el);
            unrevealed++;
        }
    }

    if (unrevealed > 0) {
        scrollHandler = () => {
            const scrollY = win.scrollY ?? win.pageYOffset ?? 0;
            const vh = win.innerHeight || doc.documentElement?.clientHeight || 0;
            const sh = Math.max(doc.documentElement?.scrollHeight || 0, doc.body?.scrollHeight || 0);
            if (sh > 0 && scrollY + vh >= sh - 48) {
                revealAll(observer);
            } else if (revealVisibleOrPassed(observer) === 0) {
                detachScrollFailsafe();
            }
        };
        win.addEventListener?.('scroll', scrollHandler, { passive: true });
    }

    win.addEventListener?.('pageshow', (event) => {
        if (event?.persisted) {
            revealAll(observer);
        } else {
            revealHashTarget();
            if (revealVisibleOrPassed(observer) === 0) {
                detachScrollFailsafe();
            }
        }
    });

    win.addEventListener?.('hashchange', () => {
        revealHashTarget();
        if (revealVisibleOrPassed(observer) === 0) {
            detachScrollFailsafe();
        }
    });
}

if (typeof document !== 'undefined' && typeof window !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initScrollReveal(document, window), { once: true });
    } else {
        initScrollReveal(document, window);
    }
}
