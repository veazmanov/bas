<x-guest-layout>
    @if (session('status') === 'login-link-sent')
        <div class="rp-flash mb-4">
            {{ __("Check your email: we've sent you a link to log in.") }}
        </div>
    @elseif (session('status') === 'request-pending')
        <div class="rp-flash mb-4">
            {{ __("Thanks! Your request to join is waiting for approval. You'll get an email with your login link once it's approved.") }}
        </div>
    @elseif (session('status'))
        <div class="rp-flash mb-4">{{ session('status') }}</div>
    @endif

    <p class="text-sm mb-4" style="color: var(--ink-soft);">
        {{ __("Ibid asks you questions about a reading and checks your answers against the text. Enter your email and we'll send you a link to log in. New readers can ask to join: you'll get your link once your request is approved.") }}
        <a href="{{ route('about') }}" style="color: inherit; text-decoration: underline;">How it works</a>
    </p>

    <form method="POST" action="{{ route('login.link') }}" class="space-y-4"
        x-data="{ submitting: false }" @submit="submitting = true">
        @csrf

        <div style="position:absolute;left:-9999px;" aria-hidden="true">
            <label for="website">Leave this field empty</label>
            <input type="text" name="website" id="website" tabindex="-1" autocomplete="off">
        </div>

        <div>
            <label for="email" class="text-xs font-semibold uppercase tracking-wide" style="color: var(--ink-soft);">{{ __('Email') }}</label>
            <input id="email" class="rp-input mt-1" type="email" name="email" value="{{ old('email') }}" required
                autofocus autocomplete="username">
            @error('email')
                <p class="rp-error mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-end pt-2">
            <button type="submit" class="rp-btn rp-btn-solid" x-bind:disabled="submitting">
                <span x-show="!submitting">{{ __('Send login link') }}</span>
                <span x-show="submitting" x-cloak>{{ __('Sending...') }}</span>
            </button>
        </div>
    </form>
</x-guest-layout>
