@php($left = $user->freeCreditLeft())
@if ($user->hasApiKey())
    {{-- Using their own key: nothing to say. --}}
@elseif ($left === null)
    {{-- Admin: unlimited use of the server key. --}}
@elseif ($left > 0)
    <div class="bas-question mb-8">
        You have <strong>${{ number_format($left, 2) }}</strong> of free use left
        (roughly {{ max(1, (int) floor($left / config('bas.anthropic.discussion_cost_estimate'))) }} {{ floor($left / config('bas.anthropic.discussion_cost_estimate')) > 1 ? 'discussions' : 'discussion' }}).
        After that, Bas will ask for your own Anthropic API key.
        @unless (request()->routeIs('settings'))
            <a href="{{ route('settings') }}">Add it now</a>.
        @endunless
    </div>
@else
    <div class="bas-question mb-8">
        @if ($user->server_spend_usd > 0)
            Your free use is used up. Add your own Anthropic API key to keep discussing.
        @else
            Bas needs your own Anthropic API key before he can start a discussion.
        @endif
        @unless (request()->routeIs('settings'))
            <a href="{{ route('settings') }}">Add your key</a>.
        @endunless
    </div>
@endif
