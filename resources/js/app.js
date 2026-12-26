import './page-loader';
import './sidebar-scroll';
import './dashboard-charts';
import './scroll-reveal';
import Alpine from 'alpinejs';

Alpine.data('ppdbExam', (questions, answerUrl, submitUrl, remaining) => ({
    questions: questions.map(q => ({ ...q, selected: q.saved, message: q.saved ? 'Tersimpan.' : 'Belum dijawab.', pending: false, failed: false })),
    index: 0, clock: '', timer: null, start: 0, expired: false,
    get answered() { return this.questions.filter(q => q.saved !== null).length; },
    get busy() { return this.questions.some(q => q.pending || q.failed); },
    init() {
        this.start = performance.now();
        const tick = () => {
            const seconds = Math.max(0, Math.ceil((remaining - (performance.now() - this.start)) / 1000));
            this.clock = `${String(Math.floor(seconds / 3600)).padStart(2, '0')}:${String(Math.floor(seconds / 60) % 60).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
            if (!seconds && !this.expired) {
                this.expired = true;
                clearInterval(this.timer);
                document.getElementById('exam-submit').requestSubmit();
            }
        };
        tick(); this.timer = setInterval(tick, 1000);
    },
    choose(question, option) {
        question.selected = option;
        question.failed = false;
        if (!question.pending) this.save(question);
    },
    retry(question) { question.failed = false; this.save(question); },
    async save(question) {
        const selected = question.selected;
        question.pending = true; question.message = 'Menyimpan...';
        try {
            const response = await fetch(answerUrl, { method: 'PATCH', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }, body: JSON.stringify({ question_id: question.id, option_id: selected, expected_revision: question.revision }) });
            const result = await response.json();
            if (!response.ok) {
                if (result.finished) { window.location.assign(submitUrl.replace(/\/kirim$/, '/selesai')); return; }
                throw new Error(result.message || 'Gagal menyimpan.');
            }
            question.saved = selected;
            question.revision = result.revision;
            question.message = 'Tersimpan.';
        } catch (error) {
            question.failed = true; question.message = error.message || 'Gagal menyimpan. Periksa koneksi Anda.';
        } finally {
            question.pending = false;
            if (!question.failed && question.selected !== question.saved) this.save(question);
        }
    },
}));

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
