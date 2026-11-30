// The loader observes native navigation without changing or submitting it.
const initializedDocuments = new WeakSet();

export function initializePageLoader(doc, win) {
    const loader = doc.querySelector('[data-page-loader]');
    if (!loader || initializedDocuments.has(doc)) return;
    initializedDocuments.add(doc);

    let timeout;
    let pending;
    const hide = () => {
        loader.hidden = true;
        win.clearTimeout(timeout);
        win.clearTimeout(pending);
        timeout = undefined;
        pending = undefined;
    };
    const show = () => {
        loader.hidden = false;
        win.clearTimeout(timeout);
        timeout = win.setTimeout(hide, 12000);
    };
    const sameTab = (target) => !target || target.toLowerCase() === '_self';
    const destination = (value) => {
        try {
            const url = new URL(value, doc.baseURI);
            return ['http:', 'https:'].includes(url.protocol) && url.origin === win.location.origin ? url : null;
        } catch {
            return null;
        }
    };
    const deferredShow = (event) => {
        // A new task runs after the whole event dispatch, including later listeners.
        win.clearTimeout(pending);
        pending = win.setTimeout(() => {
            pending = undefined;
            if (!event.defaultPrevented) show();
        }, 0);
    };
    const baseTarget = () => doc.querySelector('base[target]')?.getAttribute('target') || '';

    doc.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const element = event.target?.closest ? event.target : event.target?.parentElement;
        const link = element?.closest('a[href]');
        if (!link || link.closest('[data-no-page-loader], [disabled], [aria-disabled="true"]') || link.hasAttribute('download')) return;
        if (!sameTab(link.getAttribute('target') ?? baseTarget()) || link.relList?.contains('external')) return;
        const url = destination(link.href);
        if (!url) return;
        const current = new URL(win.location.href);
        if ((link.getAttribute('href')?.startsWith('#') || url.hash) && url.pathname === current.pathname && url.search === current.search) return;
        deferredShow(event);
    });

    doc.addEventListener('submit', (event) => {
        const form = event.target;
        const submitter = event.submitter;
        if (event.defaultPrevented || form.closest('[data-no-page-loader]') || submitter?.closest('[data-no-page-loader]')) return;
        const method = (submitter?.getAttribute('formmethod') || form.getAttribute('method') || 'get').toLowerCase();
        if (method !== 'get' && !(method === 'post' && form.hasAttribute('data-page-loader-submit'))) return;
        const target = submitter?.getAttribute('formtarget') ?? form.getAttribute('target') ?? baseTarget();
        const action = submitter?.getAttribute('formaction') ?? form.getAttribute('action') ?? win.location.href;
        if (!sameTab(target) || !destination(action)) return;
        deferredShow(event);
    });

    // Explicitly notified by audited GET filters immediately before form.submit().
    doc.addEventListener('page-loader:submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented || form?.tagName !== 'FORM' || form.closest('[data-no-page-loader]')) return;
        const method = (form.getAttribute('method') || 'get').toLowerCase();
        const target = form.getAttribute('target') ?? baseTarget();
        const action = form.getAttribute('action') ?? win.location.href;
        if (method === 'get' && sameTab(target) && destination(action)) show();
    });

    doc.addEventListener('DOMContentLoaded', hide);
    win.addEventListener('pageshow', hide);
    hide();
}

if (typeof document !== 'undefined' && typeof window !== 'undefined') {
    initializePageLoader(document, window);
}
