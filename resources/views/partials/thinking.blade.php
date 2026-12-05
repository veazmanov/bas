{{-- Rotating status lines while Bas writes. $pages: the reading's page labels; $first: whether this is the first question. --}}
<div class="bas-thinking" x-data="basThinking(@js($pages), @js($first))" role="status" aria-live="polite">
    <span class="bas-thinking-line" x-text="line" :class="{ 'is-fading': fading }"></span>
</div>
