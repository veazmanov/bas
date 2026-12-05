import Alpine from 'alpinejs';
import renderMathInElement from 'katex/contrib/auto-render';
import 'katex/dist/katex.min.css';

window.Alpine = Alpine;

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
