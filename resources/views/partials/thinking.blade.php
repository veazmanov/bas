{{-- Rotating status lines while Ibid writes. $pages: the reading's page labels; $kind: first, next or assess (reading a free answer). --}}
<div class="bas-thinking" x-data="basThinking(@js($pages), @js($kind ?? 'next'))" role="status" aria-live="polite">
    <span class="bas-thinking-line" x-text="line" :class="{ 'is-fading': fading }"></span>
</div>
