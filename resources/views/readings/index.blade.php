<x-app-layout title="Readings">
    <h1 class="bas-h1">Choose a text to discuss</h1>
    <p class="bas-lede">Each reading has two parts. <strong>Terms</strong> checks that you've got the author's key words the way the author uses them; <strong>Arguments</strong> walks through what the author is doing, step by step. Each part is {{ \App\Bas\Tutor::QUESTIONS }} questions with set answers, and every explanation points you to the page.</p>

    @include('partials.credit', ['user' => auth()->user()])

    @if (session('status'))
        <div class="rp-flash mb-6">{{ session('status') }}</div>
    @endif

    @if ($recent->isNotEmpty())
        <section class="mb-10">
            <h2 class="bas-h2">Recent discussions</h2>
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

    @foreach ($weeks as $week => $readings)
        <section class="mb-8">
            <h2 class="bas-h2">Week {{ $week }}: {{ $readings->first()->weekTitle }}</h2>
            <ul class="space-y-3">
                @foreach ($readings as $reading)
                    <li class="bas-reading {{ $reading->isAvailable() ? '' : 'is-unavailable' }}">
                        <div class="bas-ref">{!! $reading->apaHtml() !!}</div>
                        <div class="mt-2 flex items-center gap-3">
                            @if ($reading->isAvailable())
                                <div class="flex flex-wrap items-center gap-2" x-data="{ busy: false, open: false, level: 'medium', mode: 'choice' }">
                                    <button type="button" class="rp-btn rp-btn-solid" x-show="!open" @click="open = true">Start quiz</button>
                                    <div class="bas-levels" x-show="open" x-cloak role="radiogroup" aria-label="Level">
                                        @foreach (\App\Bas\Tutor::LEVELS as $level => $label)
                                            <button type="button" role="radio" :aria-checked="level === '{{ $level }}'"
                                                :class="{ 'is-on': level === '{{ $level }}' }" @click="level = '{{ $level }}'">{{ $label }}</button>
                                        @endforeach
                                    </div>
                                    <div class="bas-levels" x-show="open" x-cloak role="radiogroup" aria-label="Answers">
                                        @foreach (\App\Bas\Tutor::MODES as $mode => $label)
                                            <button type="button" role="radio" :aria-checked="mode === '{{ $mode }}'"
                                                :class="{ 'is-on': mode === '{{ $mode }}' }" @click="mode = '{{ $mode }}'">{{ $label }}</button>
                                        @endforeach
                                    </div>
                                    @foreach (\App\Bas\Tutor::PARTS as $part => $label)
                                        <form method="POST" action="{{ route('discussions.store', $reading->slug) }}" @submit="busy = true" x-show="open" x-cloak>
                                            @csrf
                                            <input type="hidden" name="part" value="{{ $part }}">
                                            <input type="hidden" name="level" :value="level" value="medium">
                                            <input type="hidden" name="mode" :value="mode" value="choice">
                                            <button type="submit" class="rp-btn rp-btn-solid" x-bind:disabled="busy">{{ $label }}</button>
                                        </form>
                                    @endforeach
                                    <span class="bas-meta" x-show="!busy">{{ $reading->pageRange() }}</span>
                                </div>
                            @else
                                <span class="bas-meta">No transcription yet</span>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</x-app-layout>
