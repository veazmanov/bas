@php($quotes = app(\App\Readings\ReadingLibrary::class)->quotes())
@php($quote = $quotes->isNotEmpty() ? $quotes->random() : null)
@if ($quote)
    <figure class="bas-greeting">
        <blockquote class="bas-math">{{ $quote->display() }}</blockquote>
        <figcaption>
            <span class="bas-greeting-cite">{{ $quote->citation() }}</span>
            <span class="bas-greeting-ref">{!! $quote->reading->apaHtml() !!}</span>
        </figcaption>
    </figure>
@endif
