{{-- $crumbs: url => label; the last one (url '') is the current page. --}}
<nav class="bas-crumbs" aria-label="Breadcrumb">
    @foreach ($crumbs as $url => $label)
        @if (str_starts_with($url, 'http') && ! $loop->last)
            <a href="{{ $url }}">{{ $label }}</a><span aria-hidden="true">›</span>
        @else
            <span @if ($loop->last) aria-current="page" @endif>{{ $label }}</span>@unless ($loop->last)<span aria-hidden="true">›</span>@endunless
        @endif
    @endforeach
</nav>
