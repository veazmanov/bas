<x-app-layout title="Discussions">
    <h1 class="bas-h1">Discussions</h1>

    @if ($discussions->isEmpty())
        <p class="bas-lede">None yet. <a href="{{ route('home') }}">Choose a reading</a> to start one.</p>
    @else
        <ul class="bas-list">
            @foreach ($discussions as $d)
                @php($r = $d->reading())
                <li>
                    <a href="{{ route('discussions.show', $d) }}">{{ $r?->author }} ({{ $r?->year }}), <em>{{ $r?->title }}</em> · {{ $d->partLabel() }}</a>
                    <span class="bas-meta">{{ $d->created_at->format('j M Y, H:i') }} · {{ $d->isFinished() ? 'finished, '.$d->score().' of '.$d->turns->where('role', 'student')->count().' right' : 'in progress' }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</x-app-layout>
