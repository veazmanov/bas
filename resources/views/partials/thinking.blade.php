{{-- Shown while Bas is writing a question (inside an Alpine scope with `busy`). $pages: the reading's page labels; $first: whether this is the first question. --}}
<div class="bas-thinking" x-show="busy" x-cloak x-data="basThinking(@js($pages), @js($first))" role="status" aria-live="polite">
    <svg class="bas-quill" viewBox="0 0 124 24" aria-hidden="true">
        <path class="bas-scribble" pathLength="100"
            d="M2 15 C 9 5, 15 21, 22 12 S 34 6, 40 14 S 52 20, 58 11 S 70 6, 76 14 S 88 19, 94 11 S 106 7, 112 14 L 122 12" />
        <circle class="bas-nib" r="2.4" />
    </svg>
    <span class="bas-thinking-line" x-text="line" :class="{ 'is-fading': fading }"></span>
</div>
