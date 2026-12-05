<x-app-layout title="Readings">
    <h1 class="bas-h1">Choose a text to discuss</h1>
    <p class="bas-lede">Each reading has two parts. <strong>Terms</strong> checks that you've got the author's key words the way the author uses them; <strong>Arguments</strong> walks through what the author is doing, step by step. Each part is {{ \App\Bas\Tutor::QUESTIONS }} questions with set answers, and every explanation points you to the page.</p>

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
                        <a href="{{ route('discussions.show', $d) }}">{{ $r?->author }} ({{ $r?->year }}), <em>{{ $r?->title }}</em> · {{ $d->partLabel() }} · {{ $d->levelLabel() }}{{ $d->isFree() ? ' · Free answer' : '' }}</a>
                        <span class="bas-meta">{{ $d->created_at->format('j M, H:i') }} · {{ $d->isFinished() ? 'finished, '.$d->score().' right' : 'in progress' }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @foreach ($courses as $course)
        <section class="mb-10">
            <h2 class="bas-course">{{ $course['title'] }} <span class="bas-meta">{{ $course['name'] }}</span></h2>
            @foreach ($course['weeks'] as $week => $readings)
                <section class="mb-8">
                    <h3 class="bas-h2">Week {{ $week }}: {{ $readings->first()->weekTitle }}</h3>
                    <ul class="space-y-3">
                        @foreach ($readings as $reading)
                            <li class="bas-reading {{ $reading->isAvailable() ? '' : 'is-unavailable' }}">
                                <div class="bas-ref">{!! $reading->apaHtml() !!}</div>
                                <div class="bas-reading-action">
                                    @if ($reading->isAvailable())
                                        <a class="rp-btn rp-btn-solid" href="{{ route('readings.show', $reading->slug) }}">Start chat</a>
                                        <span class="bas-meta">{{ $reading->pageRange() }}</span>
                                    @else
                                        <span class="bas-meta">No transcription yet</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </section>
    @endforeach
</x-app-layout>
