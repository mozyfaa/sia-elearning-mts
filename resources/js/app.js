import './page-loader';
import './sidebar-scroll';
import './dashboard-charts';
import Alpine from 'alpinejs';

Alpine.data('confirmDialog', (name) => ({
    open: false, targetForm: null, customData: null, previousFocus: null,
    show(detail) {
        if ((typeof detail === 'string' ? detail : detail?.name) !== name) return;
        this.targetForm = detail?.form || null;
        this.customData = detail?.data || null;
        this.previousFocus = document.activeElement;
        this.open = true;
        document.body.classList.add('overflow-hidden');
        this.$nextTick(() => this.$refs.cancel.focus());
    },
    close() {
        this.open = false;
        document.body.classList.remove('overflow-hidden');
        this.previousFocus?.focus();
    },
    trap(event) {
        const nodes = [...this.$refs.panel.querySelectorAll('button:not(:disabled), a[href], input:not(:disabled), select, textarea')];
        const first = nodes[0], last = nodes.at(-1);
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
        if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
    },
    confirm() {
        if (this.targetForm) {
            const form = document.getElementById(this.targetForm);
            if (!form || !form.reportValidity()) return;
            form.requestSubmit();
        }
        else this.$dispatch('confirmed', { name, data: this.customData });
        this.close();
    },
}));

window.Alpine = Alpine;
Alpine.start();
