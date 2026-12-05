{{-- Free answers: Bas asks, the student writes, Bas assesses and asks the next question in the same reply. --}}
@php($n = 0)
@foreach ($turns as $i => $turn)
    @if ($turn->role === \App\Models\Turn::STUDENT)
        <div class="bas-msg is-me">
            <div class="bas-bubble bas-free-answer">{{ $turn->body }}</div>
        </div>
        @continue
    @endif

    @if (filled($turn->body))
        @php($verdict = ($turns[$i - 1] ?? null)?->verdict)
        <div class="bas-msg is-bas">
            <div class="bas-bubble bas-feedback {{ ['right' => 'is-correct', 'partly' => 'is-partly', 'wrong' => 'is-wrong'][$verdict] ?? 'is-plain' }}">
                <div class="bas-who">{{ ['right' => 'Right', 'partly' => 'Partly', 'wrong' => 'Not quite'][$verdict] ?? 'Bas' }}</div>
                <div class="bas-prose bas-math">{{ $turn->body }}</div>
                @include('discussions.citations', ['citations' => $turn->citations ?? [], 'author' => $author])
            </div>
        </div>
    @endif

    @if (filled($turn->question))
        @php($n++)
        <div class="bas-msg is-bas" id="q{{ $n }}">
            <div class="bas-bubble">
                @unless ($discussion->isOpenEnded())
                    <div class="bas-who">Question {{ $n }} of {{ \App\Bas\Tutor::QUESTIONS }}</div>
                @endunless
                <div class="bas-prose bas-math">{{ $turn->question }}</div>
            </div>
        </div>
    @endif
@endforeach

@if ($discussion->openQuestion() && ! $discussion->isFinished())
    <form method="POST" action="{{ route('discussions.answer', $discussion) }}" data-bas-async
        class="bas-compose" x-data="{ busy: false, text: '' }" @submit="busy = true">
        @csrf
        <textarea name="answer" rows="4" x-model="text" required maxlength="5000" aria-label="Your answer"
            placeholder="{{ $discussion->isOpenEnded() ? 'Your reply, a point of your own, or a question…' : 'Your answer, in your own words…' }}"
            @keydown.meta.enter.prevent="$el.form.requestSubmit()" @keydown.ctrl.enter.prevent="$el.form.requestSubmit()"></textarea>
        <div class="flex items-center justify-between gap-3">
            <span class="bas-meta">⌘/Ctrl + Enter to send</span>
            <button type="submit" class="rp-btn rp-btn-solid" x-bind:disabled="busy || text.trim() === ''">Send</button>
        </div>
    </form>
@endif
