<x-app-layout :title="$course['title']">
    @include('partials.breadcrumb', ['crumbs' => [route('home') => 'Courses', '' => $course['title']]])
    <h1 class="bas-h1">{{ $course['name'] }}</h1>
    @unless ($open)
        <div class="rp-flash mb-6">This course is open to invited readers only for now. You can see its readings, but not start a chat.</div>
    @endunless
    <p class="bas-lede">Pick a reading and start a chat. <strong>Terms</strong> checks that you've got the author's key words the way the author uses them; <strong>Arguments</strong> walks through what the author is doing, step by step; in a <strong>Free discussion</strong> you ask Ibid about the text. Every answer points you to the page.</p>

    @foreach ($course['weeks'] as $week => $readings)
        <section class="mb-8">
            <h3 class="bas-h2">Week {{ $week }}: {{ $readings->first()->weekTitle }}</h3>
            <ul class="space-y-3">
                @foreach ($readings as $reading)
                    <li class="bas-reading {{ $open && $reading->isAvailable() ? '' : 'is-unavailable' }}">
                        <div class="bas-ref">{!! $reading->apaHtml() !!}</div>
                        <div class="bas-reading-action">
                            @if (! $open)
                                <span class="bas-meta">Invited readers only</span>
                            @elseif ($reading->isAvailable())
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
</x-app-layout>
