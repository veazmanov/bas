<x-app-layout title="Courses">

    <h1 class="bas-h1">Courses</h1>

    @include('partials.credit', ['user' => auth()->user()])

    @if (session('status'))
        <div class="rp-flash mb-6">{{ session('status') }}</div>
    @endif


    <ul class="space-y-3">
        @foreach ($courses as $slug => $course)
            @php($readings = $course['weeks']->flatten(1))
            @php($open = auth()->user()->canReadCourse($course, $slug))
            <li class="bas-reading {{ $open ? '' : 'is-unavailable' }}">
                <div class="bas-ref" style="padding-left: 0; text-indent: 0;">
                    <a href="{{ route('courses.show', $slug) }}" class="font-semibold" style="color: var(--ink);">{{ $course['title'] }}</a>
                    <span class="bas-meta">{{ $course['name'] }}</span>
                    <div class="bas-meta">{{ $readings->count() }} readings over {{ $course['weeks']->count() }} weeks, {{ $readings->filter->isAvailable()->count() }} ready to discuss{{ $open ? '' : ' · open to invited readers only' }}</div>
                </div>
                <div class="bas-reading-action">
                    <a class="rp-btn rp-btn-solid" href="{{ route('courses.show', $slug) }}">Readings</a>
                </div>
            </li>
        @endforeach
    </ul>
</x-app-layout>
