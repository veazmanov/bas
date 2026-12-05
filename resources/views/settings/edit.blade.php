<x-app-layout title="Settings">
    <h1 class="bas-h1">Your Anthropic API key</h1>
    <p class="bas-lede">
        Ibid runs on Claude. Every reader gets some free use to try it out; after that, add your own Anthropic API key and chats are billed to your own Anthropic account.
    </p>

    <p class="bas-meta mb-4">Model: Claude (<code>{{ config('bas.anthropic.model') }}</code>). Coming soon: more models.</p>

    @include('partials.credit', ['user' => $user])

    @if (session('status'))
        <div class="rp-flash mb-6">{{ session('status') }}</div>
    @endif

    @if ($user->hasApiKey())
        <div class="bas-reading mb-6 flex items-center justify-between gap-4">
            <div>
                <div class="bas-who">Saved key</div>
                <code>{{ $user->maskedApiKey() }}</code>
            </div>
            <form method="POST" action="{{ route('settings.api-key.destroy') }}" onsubmit="return confirm('Remove your API key?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="bas-link">Remove</button>
            </form>
        </div>
    @endif

    <form method="POST" action="{{ route('settings.api-key.update') }}" class="space-y-3"
        x-data="{ busy: false }" @submit="busy = true">
        @csrf
        @method('PUT')
        <label for="anthropic_api_key" class="bas-who">{{ $user->hasApiKey() ? 'Replace with a new key' : 'API key' }}</label>
        <input id="anthropic_api_key" name="anthropic_api_key" type="password" class="rp-input" required
            placeholder="sk-ant-..." autocomplete="off" spellcheck="false" @unless ($user->hasApiKey()) autofocus @endunless>
        @error('anthropic_api_key')
            <p class="rp-error">{{ $message }}</p>
        @enderror
        <div class="flex items-center justify-end">
            <button type="submit" class="rp-btn rp-btn-solid" x-bind:disabled="busy">
                <span x-show="!busy">Check and save</span>
                <span x-show="busy" x-cloak>Checking with Anthropic…</span>
            </button>
        </div>
    </form>

    <div class="bas-prose mt-10" style="font-size: 15px; color: var(--ink-soft);">
        <p class="mb-3"><strong>Getting a key.</strong> Sign in at <a href="https://console.anthropic.com/settings/keys" target="_blank" rel="noopener">console.anthropic.com</a>, open Settings → API keys and click Create key. The API is billed separately from a Claude subscription, so add some credit under Billing too.</p>
        <p><strong>How it's kept.</strong> The key is checked with Anthropic before saving, stored encrypted, never shown again in full, and only used to run your own chats. You can remove it at any time.</p>
    </div>
</x-app-layout>
