<footer class="px-4 py-8 text-center text-sm" style="color: var(--ink-soft);">
    <div>Comments / questions? Email <a href="mailto:{{ config('bas.contact_email') }}" style="color: inherit; text-decoration: underline;">{{ config('bas.contact_email') }}</a></div>
    <div class="mt-1">
        <a href="{{ route('about') }}" style="color: inherit; text-decoration: underline;">About</a>
        · <a href="{{ route('privacy') }}" style="color: inherit; text-decoration: underline;">Privacy</a>
        · Ibid is open source: <a href="https://github.com/veazmanov/ibid" style="color: inherit; text-decoration: underline;">github.com/veazmanov/ibid</a>
        · @include('partials.theme-toggle')
    </div>
</footer>
