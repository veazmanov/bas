import Alpine from 'alpinejs';
import renderMathInElement from 'katex/contrib/auto-render';
import 'katex/dist/katex.min.css';

window.Alpine = Alpine;

// What Bas is up to while a question is being written: rotating, page-specific status lines.
Alpine.data('basThinking', (pages, first) => ({
    line: '',
    fading: false,
    init() {
        const page = () => pages.length ? pages[Math.floor(Math.random() * pages.length)] : 'the text';
        const steps = [
            ...(first ? ['Opening the text…', `Reading ${pages[0] ?? 'the first page'}…`] : ['Thinking about your answer…']),
            () => `Rereading ${page()}…`,
            'Choosing what to ask next…',
            () => `Hunting for the exact words on ${page()}…`,
            'Making the wrong answers tempting…',
            () => `Checking a quotation against ${page()}…`,
            'Explaining why each answer is right or wrong…',
            'Almost there…',
        ];
        let i = 0;
        const show = () => {
            const step = steps[Math.min(i, steps.length - 1)];
            this.line = typeof step === 'function' ? step() : step;
            i++;
        };
        show();
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.$watch('busy', (busy) => {
            if (!busy || this.timer) return;
            this.timer = setInterval(() => {
                if (i >= steps.length) return; // stay on "Almost there…"
                if (reduced) return show();
                this.fading = true;
                setTimeout(() => { show(); this.fading = false; }, 300);
            }, 2600);
        });
    },
}));

Alpine.start();

// Bas writes mathematical notation as TeX: $...$ inline, $$...$$ on its own line.
// Only text Bas wrote is rendered (.bas-math), so dollar amounts elsewhere stay as they are.
document.querySelectorAll('.bas-math').forEach((el) => renderMathInElement(el, {
    delimiters: [
        { left: '$$', right: '$$', display: true },
        { left: '$', right: '$', display: false },
        { left: '\\(', right: '\\)', display: false },
    ],
    throwOnError: false,
}));

// Light/dark toggle: the choice is remembered; until then the system setting applies.
document.querySelectorAll('[data-theme-toggle]').forEach((button) => button.addEventListener('click', () => {
    const root = document.documentElement;
    const dark = root.dataset.theme
        ? root.dataset.theme === 'dark'
        : window.matchMedia('(prefers-color-scheme: dark)').matches;
    root.dataset.theme = dark ? 'light' : 'dark';
    try { localStorage.setItem('bas-theme', root.dataset.theme); } catch (e) {}
}));
