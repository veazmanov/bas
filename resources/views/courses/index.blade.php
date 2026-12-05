<x-app-layout title="Courses">
    @include('partials.greeting')

    <h1 class="bas-h1">Courses</h1>

    @include('partials.credit', ['user' => auth()->user()])

    @if (session('status'))
        <div class="rp-flash mb-6">{{ session('status') }}</div>
    @endif

    @if ($recent->isNotEmpty())
        <section class="mb-10">
            <h2 class="bas-h2">Recent chats</h2>
            <ul class="bas-list">
                @foreach ($recent as $d)
                    @php($r = $d->reading())
                    <li>
                        <a href="{{ route('discussions.show', $d) }}">{{ $r?->author }} ({{ $r?->year }}), <em>{{ $r?->title }}</em> · {{ $d->settingsLabel() }}</a>
                        <span class="bas-meta">{{ $d->created_at->format('j M, H:i') }} · {{ $d->statusLabel() }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <ul class="space-y-3">
        @foreach ($courses as $slug => $course)
            @php($readings = $course['weeks']->flatten(1))
            <li class="bas-reading">
                <div class="bas-ref" style="padding-left: 0; text-indent: 0;">
                    <a href="{{ route('courses.show', $slug) }}" class="font-semibold" style="color: var(--ink);">{{ $course['title'] }}</a>
                    <span class="bas-meta">{{ $course['name'] }}</span>
                    <div class="bas-meta">{{ $readings->count() }} readings over {{ $course['weeks']->count() }} weeks, {{ $readings->filter->isAvailable()->count() }} ready to discuss</div>
                </div>
                <div class="bas-reading-action">
                    <a class="rp-btn rp-btn-solid" href="{{ route('courses.show', $slug) }}">Readings</a>
                </div>
            </li>
        @endforeach
    </ul>
</x-app-layout>
