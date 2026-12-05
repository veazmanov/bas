{{-- Block quotations from the text, with the words that carry the point highlighted. --}}
@foreach ($citations ?? [] as $c)
    @php($hl = $c['highlight'] ?? '')
    @php($at = $hl !== '' ? mb_stripos($c['quote'], $hl) : false)
    <figure class="bas-quote {{ $c['verified'] ? '' : 'is-unverified' }}">
        <blockquote class="bas-math">@if ($at !== false){{ mb_substr($c['quote'], 0, $at) }}<mark>{{ mb_substr($c['quote'], $at, mb_strlen($hl)) }}</mark>{{ mb_substr($c['quote'], $at + mb_strlen($hl)) }}@else{{ $c['quote'] }}@endif</blockquote>
        <figcaption>
            {{ $author ?? '' }}{{ isset($author) ? ', ' : '' }}{{ $c['page'] }}@if ($at !== false), emphasis mine @endif
            @unless ($c['verified'])
                <span class="bas-cite-flag" title="This passage could not be found in the transcription; check it against the text.">not found in text</span>
            @endunless
        </figcaption>
    </figure>
@endforeach
