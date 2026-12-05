<?php

use App\Bas\Tutor;
use App\Readings\CitationChecker;
use App\Readings\Reading;

function reading(array $pages): Reading
{
    $path = tempnam(sys_get_temp_dir(), 'bas');
    $text = '';
    foreach ($pages as $label => $body) {
        $text .= "=== {$label} ===\n\n{$body}\n\n";
    }
    file_put_contents($path, $text);

    return new Reading('x', 1, 'W', 'A', 'T', '2000', 'A. (2000). T.', null, $path);
}

test('a quotation on the cited page is verified, ignoring case, punctuation and line-break hyphens', function () {
    $r = reading(['p. 10' => "The explanans must be ex-\nplanatory, as it were.", 'p. 11' => 'Other text.']);

    $c = (new CitationChecker)->check($r, '10', 'the explanans must be explanatory as it were');
    expect($c)->toMatchArray(['page' => 'p. 10', 'verified' => true]);
});

test('a quotation on a different page is verified and its page corrected', function () {
    $r = reading(['p. 10' => 'Nothing here.', 'p. 11' => 'Laws of nature are general.']);

    $c = (new CitationChecker)->check($r, 'p. 10', 'Laws of nature are general');
    expect($c)->toMatchArray(['page' => 'p. 11', 'claimed_page' => 'p. 10', 'verified' => true]);
});

test('a quotation running across a page break is verified with a page range', function () {
    $r = reading(['p. 10' => 'The first half of a', 'p. 11' => 'sentence ends here.']);

    $c = (new CitationChecker)->check($r, 'p. 10', 'first half of a sentence ends here');
    expect($c)->toMatchArray(['page' => 'p. 10–11', 'verified' => true]);
});

test('an invented or tiny quotation is not verified', function () {
    $r = reading(['p. 10' => 'Real text about explanation.']);

    expect((new CitationChecker)->check($r, 'p. 10', 'Invented words about causation')['verified'])->toBeFalse();
    expect((new CitationChecker)->check($r, 'p. 10', 'text')['verified'])->toBeFalse();
});

test('quotations with TeX maths match the TeX in the transcription, or the same maths written plainly', function () {
    $r = reading(['p. 26' => 'the action $do(X = x_0)$ and is denoted as $P(y, z \mid do(x_0))$. It is']);
    $checker = new CitationChecker;

    expect($checker->check($r, 'p. 26', 'the action $do(X = x_0)$ and is denoted as $P(y, z \mid do(x_0))$')['verified'])->toBeTrue();
    expect($checker->check($r, 'p. 26', 'the action do(X = x0) and is denoted as P(y, z | do(x0))')['verified'])->toBeTrue();
});

test('earlier turns can be replayed without their thinking', function () {
    $messages = [
        ['role' => 'user', 'content' => 'Ask question 1.'],
        ['role' => 'assistant', 'content' => [['type' => 'thinking', 'thinking' => '', 'signature' => 's'], ['type' => 'text', 'text' => '{}']]],
    ];

    expect(Tutor::withoutThinking($messages)[1]['content'])->toBe([['type' => 'text', 'text' => '{}']]);
});
