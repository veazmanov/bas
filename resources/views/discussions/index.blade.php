<x-app-layout title="Chats">
    <h1 class="bas-h1">Chats</h1>

    @if (session('status'))
        <div class="rp-flash mb-6">{{ session('status') }}</div>
    @endif

    @if ($discussions->isEmpty())
        <p class="bas-lede">None yet. <a href="{{ route('home') }}">Choose a reading</a> to start one.</p>
    @else
        <ul class="bas-list">
            @foreach ($discussions as $d)
                @php($r = $d->reading())
                <li>
                    <a href="{{ route('discussions.show', $d) }}">{{ $r?->author }} ({{ $r?->year }}{{ $r?->hidden ? ', manuscript' : '' }}), <em>{{ $r?->title }}</em> · {{ $d->settingsLabel() }}</a>
                    <span class="bas-meta">{{ $d->created_at->format('j M Y, H:i') }} · {{ $d->statusLabel() }}</span>
                    <form method="POST" action="{{ route('discussions.destroy', $d) }}" class="inline bas-meta"
            onsubmit="return confirm('Delete this chat? This can\'t be undone.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="bas-link">Delete</button>
        </form>
                </li>
            @endforeach
        </ul>
    @endif
</x-app-layout>
