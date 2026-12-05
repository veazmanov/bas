<x-app-layout title="Discussions">
    <h1 class="bas-h1">Discussions</h1>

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
                    <a href="{{ route('discussions.show', $d) }}">{{ $r?->author }} ({{ $r?->year }}), <em>{{ $r?->title }}</em> · {{ $d->partLabel() }} · {{ $d->levelLabel() }}{{ $d->isFree() ? ' · Free answer' : '' }}</a>
                    <span class="bas-meta">{{ $d->created_at->format('j M Y, H:i') }} · {{ $d->isFinished() ? 'finished, '.$d->score().' of '.$d->turns->where('role', 'student')->count().' right' : 'in progress' }}</span>
                    <form method="POST" action="{{ route('discussions.destroy', $d) }}" class="inline bas-meta"
            onsubmit="return confirm('Delete this discussion? This can\'t be undone.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="bas-link">Delete</button>
        </form>
                </li>
            @endforeach
        </ul>
    @endif
</x-app-layout>
