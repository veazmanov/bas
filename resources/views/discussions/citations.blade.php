@if (! empty($citations))
    <ul class="bas-citations">
        @foreach ($citations as $c)
            <li class="{{ $c['verified'] ? '' : 'is-unverified' }}">
                <span class="bas-cite-page">{{ $c['page'] }}</span>
                <q class="bas-math">{{ $c['quote'] }}</q>
                @unless ($c['verified'])
                    <span class="bas-cite-flag" title="This quotation could not be found in the transcription; check it against the text.">not found in text</span>
                @endunless
            </li>
        @endforeach
    </ul>
@endif
