<x-app-layout :title="$reading?->title">
    <div class="mb-8">
        <a href="{{ route('home') }}" class="bas-meta">&larr; Readings</a>
        <div class="bas-ref mt-2">{!! $reading?->apaHtml() !!}</div>
        <div class="bas-meta mt-1">
            <span class="bas-part">{{ $discussion->partLabel() }}</span>
            Started {{ $discussion->created_at->format('j M Y, H:i') }}
        </div>
    </div>

    @php($turns = $discussion->turns->values())
    @php($n = 0)

    @foreach ($turns as $i => $turn)
        @continue($turn->role !== \App\Models\Turn::BAS)
        @php($n++)
        @php($answer = $turns[$i + 1] ?? null)

        <section class="bas-turn" id="q{{ $n }}">
            <div class="bas-who">Question {{ $n }} of {{ \App\Bas\Tutor::QUESTIONS }}</div>
            <div class="bas-prose bas-math mb-3">{{ $turn->question }}</div>

            @if (empty($turn->options))
                {{-- Asked by the earlier free-text version of Bas: no set answers to show. --}}
                @if ($answer?->body)
                    <div class="bas-prose bas-meta">Your answer: {{ $answer->body }}</div>
                @endif
                <p class="bas-meta">This question is from an earlier version of Bas and can't be answered here. Start a new part from the readings page.</p>
            @elseif ($answer === null && ! $discussion->isFinished())
                {{-- Unanswered: each answer is a button. --}}
                <div class="space-y-2" x-data="{ busy: false }">
                    @foreach ($turn->options as $k => $option)
                        <form method="POST" action="{{ route('discussions.answer', $discussion) }}" @submit="busy = true">
                            @csrf
                            <input type="hidden" name="choice" value="{{ $k }}">
                            <button type="submit" class="bas-option" x-bind:disabled="busy">
                                <span class="bas-letter">{{ chr(65 + $k) }}</span>
                                <span class="bas-math">{{ $option['text'] }}</span>
                            </button>
                        </form>
                    @endforeach
                </div>
            @else
                <div class="space-y-2">
                    @foreach ($turn->options as $k => $option)
                        @php($chosen = $answer?->choice === $k)
                        <div class="bas-option is-static {{ $option['correct'] ? 'is-correct' : '' }} {{ $chosen && ! $option['correct'] ? 'is-wrong' : '' }} {{ $chosen ? 'is-chosen' : '' }}">
                            <span class="bas-letter">{{ chr(65 + $k) }}</span>
                            <span>
                                <span class="bas-math">{{ $option['text'] }}</span>
                                @if ($chosen)<span class="bas-meta">· your answer</span>@endif
                            </span>
                        </div>
                    @endforeach
                </div>

                @php($shown = collect($turn->options)->filter(fn ($o, $k) => $answer?->choice === $k || $o['correct']))
                @foreach ($shown as $k => $option)
                    <div class="bas-feedback {{ $option['correct'] ? 'is-correct' : 'is-wrong' }}">
                        <div class="bas-who">
                            {{ chr(65 + $k) }}:
                            @if ($answer?->choice === $k)
                                {{ $option['correct'] ? 'Right' : 'Not quite' }}
                            @else
                                The right answer
                            @endif
                        </div>
                        <div class="bas-prose bas-math">{{ $option['feedback'] }}</div>
                        @include('discussions.citations', ['citations' => $option['citations']])
                    </div>
                @endforeach
            @endif
        </section>
    @endforeach

    @if ($discussion->isFinished())
        @php($answered = $turns->where('role', \App\Models\Turn::STUDENT)->count())
        <div class="bas-ended">
            <div class="bas-prose">
                You got <strong>{{ $discussion->score() }} of {{ $answered }}</strong> right.
                @if ($pages = $discussion->pagesToReread())
                    Worth rereading: {{ implode(', ', $pages) }}.
                @endif
            </div>
            <div class="mt-4 flex flex-wrap gap-3" x-data="{ busy: false }">
                @foreach (\App\Bas\Tutor::PARTS as $part => $label)
                    <form method="POST" action="{{ route('discussions.store', $discussion->reading_slug) }}" @submit="busy = true">
                        @csrf
                        <input type="hidden" name="part" value="{{ $part }}">
                        <button type="submit" class="rp-btn {{ $part === $discussion->part ? '' : 'rp-btn-solid' }}" x-bind:disabled="busy">
                            {{ $part === $discussion->part ? 'New questions on '.strtolower($label) : 'Go on to '.strtolower($label) }}
                        </button>
                    </form>
                @endforeach
                @include('partials.thinking', ['pages' => array_keys($discussion->reading()?->pages() ?? []), 'first' => true])
            </div>
        </div>
    @else
        @if ($discussion->openQuestion() === null)
            <form method="POST" action="{{ route('discussions.next', $discussion) }}" class="mt-2 flex items-center gap-3"
                x-data="{ busy: false }" @submit="busy = true">
                @csrf
                <button type="submit" class="rp-btn rp-btn-solid" x-bind:disabled="busy" autofocus>
                    <span x-show="!busy">Next question</span>
                    <span x-show="busy" x-cloak>Writing…</span>
                </button>
                @include('partials.thinking', ['pages' => array_keys($discussion->reading()?->pages() ?? []), 'first' => false])
            </form>
        @endif

        <form method="POST" action="{{ route('discussions.finish', $discussion) }}" class="mt-8"
            onsubmit="return confirm('End this part now?')">
            @csrf
            <button type="submit" class="bas-link">End this part</button>
        </form>
    @endif

    <form method="POST" action="{{ route('discussions.destroy', $discussion) }}" class="mt-4"
            onsubmit="return confirm('Delete this discussion? This can\'t be undone.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="bas-link">Delete this discussion</button>
        </form>
</x-app-layout>
