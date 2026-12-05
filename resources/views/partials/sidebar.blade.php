{{-- Recent chats, beside every page (a drawer on narrow screens). --}}
@php($chats = auth()->user()->discussions()->latest()->take(30)->get())
@php($current = request()->route('discussion'))
<aside class="bas-sidebar" :class="{ 'is-open': sidebar }" aria-label="Recent chats">
    <div class="bas-sidebar-head">
        <span class="bas-who">Recent chats</span>
        <button type="button" class="bas-sidebar-close" @click="sidebar = false" aria-label="Close">×</button>
    </div>
    @if ($chats->isEmpty())
        <p class="bas-meta px-3">None yet. Pick a reading and start a chat.</p>
    @else
        <ul>
            @foreach ($chats as $d)
                @php($r = $d->reading())
                <li>
                    <a href="{{ route('discussions.show', $d) }}" class="{{ $current?->is($d) ? 'is-current' : '' }}">
                        <span class="bas-sidebar-title">{{ $r?->author }} ({{ $r?->year }}){{ $r?->hidden ? ', manuscript' : '' }}</span>
                        <span class="bas-sidebar-sub"><em>{{ $r?->title }}</em></span>
                        <span class="bas-sidebar-sub">{{ $d->partLabel() }} · {{ $d->isFinished() ? 'finished' : 'in progress' }} · {{ $d->created_at->format('j M') }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        <a href="{{ route('discussions.index') }}" class="bas-sidebar-all">All chats</a>
    @endif
    <div class="bas-sidebar-menu bas-narrow-only">
        <a href="{{ route('settings') }}">Settings</a>
        <a href="{{ route('about') }}">About</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Log out</button>
        </form>
    </div>
</aside>
<div class="bas-sidebar-backdrop" x-show="sidebar" x-cloak @click="sidebar = false"></div>
