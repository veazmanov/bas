<x-app-layout :title="$reading?->title">
    <div class="mb-8">
        @php($course = $reading ? app(\App\Readings\ReadingLibrary::class)->courses()->get($reading->course) : null)
        @include('partials.breadcrumb', ['crumbs' => array_filter([
            route('home') => 'Courses',
            ($course ? route('courses.show', $reading->course) : '-') => $course['title'] ?? null,
            ($reading && ! $reading->hidden && $reading->isAvailable() ? route('readings.show', $reading->slug) : '--') => $reading ? $reading->author.' ('.$reading->year.')' : null,
            '' => $discussion->partLabel(),
        ])])
        <div class="bas-ref mt-2">{!! $reading?->apaHtml() !!}</div>
        <div class="bas-meta mt-1">
            <span class="bas-part">{{ $discussion->settingsLabel() }}</span>
            Started {{ $discussion->created_at->format('j M Y, H:i') }}
            · <span title="The model Ibid runs on">{{ \App\Bas\Tutor::modelLabel($discussion->modelId()) }}</span>
            · <a href="{{ route('discussions.export', $discussion) }}" class="bas-link">Export as text</a>
        </div>
    </div>

    <div data-bas-discussion
        data-next-url="{{ route('discussions.next', $discussion) }}"
        data-chat-url="{{ route('discussions.chat', $discussion) }}"
        data-settings-url="{{ route('settings') }}">
        @include('discussions.chat')

        {{-- Without JavaScript, ask for the next question with a plain form. --}}
        @if ($discussion->awaitingQuestion())
            <noscript>
                <form method="POST" action="{{ route('discussions.next', $discussion) }}" class="mt-4">
                    @csrf
                    <button type="submit" class="rp-btn rp-btn-solid">Next question</button>
                </form>
            </noscript>
        @endif
    </div>

    <div class="mt-10 flex gap-6">
        @unless ($discussion->isFinished())
            <form method="POST" action="{{ route('discussions.finish', $discussion) }}"
                onsubmit="return confirm('{{ $discussion->isOpenEnded() ? 'End this discussion?' : 'End this part now?' }}')">
                @csrf
                <button type="submit" class="bas-link">{{ $discussion->isOpenEnded() ? 'End the discussion' : 'End this part' }}</button>
            </form>
        @endunless
        <a href="{{ route('discussions.export', $discussion) }}" class="bas-link">Export as text</a>
        <form method="POST" action="{{ route('discussions.destroy', $discussion) }}"
            onsubmit="return confirm('Delete this chat? This can\'t be undone.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="bas-link">Delete this chat</button>
        </form>
    </div>
</x-app-layout>
