// Keep the desktop menu position within this tab and this authenticated context.
const initialized = new WeakSet();

export function initializeSidebarScroll(doc, win) {
    const menu = doc.querySelector('[data-sidebar-scroll]');
    if (!menu || initialized.has(menu)) return;
    const { sidebarRole, sidebarUser, sidebarId } = menu.dataset;
    if (!sidebarRole || !sidebarUser || !sidebarId) return;
    initialized.add(menu);

    const key = `sia:sidebar-scroll:v1:${sidebarRole}:${sidebarUser}:${sidebarId}`;
    const desktop = win.matchMedia('(min-width: 1024px)');
    let wasDesktop = desktop.matches;
    let interacting = false;
    let initialLayout = true;
    let pending;
    let latest;
    const max = () => Math.max(0, menu.scrollHeight - menu.clientHeight);
    const read = () => {
        try {
            const raw = win.sessionStorage.getItem(key);
            if (raw === null || raw.trim() === '') return null;
            const value = Number(raw);
            return Number.isFinite(value) && value >= 0 ? value : null;
        } catch { return null; }
    };
    const flush = () => {
        if (pending !== undefined) win.cancelAnimationFrame(pending);
        pending = undefined;
        if (latest === undefined) return;
        try { win.sessionStorage.setItem(key, String(latest)); } catch { /* Storage is optional. */ }
        latest = undefined;
    };
    const restore = () => {
        if (!desktop.matches || !menu.clientHeight) return;
        const value = read();
        if (value !== null) menu.scrollTop = Math.min(value, max());
    };

    // Vite modules are deferred: the menu exists and CSS can be measured here.
    restore();
    win.requestAnimationFrame(() => {
        // Allow a late initial layout to settle without overriding user input.
        if (initialLayout && !interacting) restore();
        initialLayout = false;
    });
    for (const type of ['wheel', 'touchstart', 'pointerdown', 'keydown']) {
        menu.addEventListener(type, () => { if (desktop.matches) interacting = true; }, { passive: true });
    }
    menu.addEventListener('scroll', () => {
        if (!desktop.matches || !interacting || max() === 0) return;
        latest = Math.max(0, Math.min(menu.scrollTop, max()));
        if (pending === undefined) pending = win.requestAnimationFrame(flush);
    }, { passive: true });
    win.addEventListener('pagehide', () => {
        initialLayout = false;
        flush();
    });
    win.addEventListener('pageshow', (event) => {
        // A BFCache entry already owns its DOM and scroll position.
        if (event.persisted) interacting = false;
    });
    win.addEventListener('resize', () => {
        flush();
        interacting = false;
        const isDesktop = desktop.matches;
        if (isDesktop && !wasDesktop) restore();
        wasDesktop = isDesktop;
    });
}

if (typeof document !== 'undefined' && typeof window !== 'undefined') {
    initializeSidebarScroll(document, window);
}
