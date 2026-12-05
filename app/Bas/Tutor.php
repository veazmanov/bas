<?php

namespace App\Bas;

use Anthropic\Client;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\BadRequestException;
use Anthropic\Core\Exceptions\PermissionDeniedException;
use Anthropic\Messages\Message;
use App\Models\Discussion;
use App\Models\Turn;
use App\Readings\CitationChecker;
use App\Readings\Reading;
use RuntimeException;

/**
 * Bas: asks set-answer questions about a single reading, in one of two
 * parts: the text's key terms, or its argumentative moves.
 *
 * Each API call produces one question with four answers, and for every
 * answer a page-cited explanation of why it is or isn't the author's view.
 * The student clicks an answer and sees its explanation at once, with no
 * second call. The next question is asked with the student's choices so far
 * in the conversation.
 *
 * Every request carries the whole page-tagged transcription in the system
 * prompt (cached for an hour, so a discussion pays for the text roughly
 * once). Each quotation Bas gives is checked against the transcription
 * before it is shown.
 */
class Tutor
{
    /** Questions per part. */
    public const QUESTIONS = 5;

    public const PARTS = [
        'terms' => 'Terms',
        'arguments' => 'Arguments',
    ];

    public const LEVELS = [
        'easy' => 'Easy',
        'medium' => 'Medium',
        'hard' => 'Hard',
    ];

    public function __construct(private readonly CitationChecker $checker) {}

    /** Ask the next question (the first, when the discussion is new). */
    public function nextQuestion(Discussion $discussion): Turn
    {
        $reading = $discussion->reading() ?? throw new RuntimeException('Unknown reading.');
        $discussion->load('turns');

        if ($discussion->questionCount() >= self::QUESTIONS) {
            throw new RuntimeException('This part is already finished.');
        }

        $user = $discussion->user;
        $key = $user->apiKeyForRequest() ?? throw new MissingApiKey(
            $user->server_spend_usd > 0
                ? 'Your free credit is used up. Add your own Anthropic API key in Settings to keep going.'
                : 'Add your Anthropic API key in Settings before starting a discussion.'
        );

        try {
            $result = $this->send([
                'api_key' => $key['key'],
                'system' => $this->system($reading),
                'messages' => $this->messages($discussion),
            ]);
        } catch (MissingApiKey $e) {
            if ($key['source'] === 'server') {
                // Our own key failed: not the reader's problem to fix.
                report($e);
                throw new RuntimeException('Bas could not be reached just now. Please try again later.');
            }
            throw $e;
        }

        $cost = Pricing::cost($result['usage']);
        if ($key['source'] === 'server') {
            $user->increment('server_spend_usd', $cost);
        }

        $data = json_decode($result['text'], true);
        if (! is_array($data) || blank($data['question'] ?? null) || count($data['options'] ?? []) < 2
            || collect($data['options'])->where('correct', true)->count() !== 1) {
            throw new RuntimeException('Bas wrote a question that did not come out right. Please try again.');
        }

        $options = array_map(fn (array $o) => [
            'text' => trim($o['text']),
            'correct' => (bool) $o['correct'],
            'feedback' => trim($o['feedback']),
            'citations' => array_map(
                fn (array $c) => $this->checker->check($reading, (string) $c['page'], trim((string) $c['quote']))
                    + ['highlight' => trim((string) ($c['highlight'] ?? ''))],
                $o['citations'] ?? [],
            ),
        ], $data['options']);

        return $discussion->turns()->create([
            'role' => Turn::BAS,
            'question' => trim($data['question']),
            'options' => $options,
            'content_blocks' => $result['blocks'],
            'usage' => $result['usage'],
            'key_source' => $key['source'],
            'cost_usd' => $cost,
        ]);
    }

    /**
     * Calls the Messages API. Returns the JSON text, the raw content blocks
     * (replayed unchanged on the next turn) and usage. Overridden in tests.
     *
     * @param  array{api_key: string, system: array, messages: array}  $request
     * @return array{text: string, blocks: array, usage: array}
     */
    protected function send(array $request): array
    {
        $client = new Client(apiKey: $request['api_key']);

        try {
            try {
                $message = $this->create($client, $request);
            } catch (BadRequestException $e) {
                // Earlier turns' thinking is bound to the exact system prompt.
                // If the prompt or the transcription changed mid-discussion
                // (a deploy), replay those turns without their thinking.
                if (! str_contains($e->getMessage(), 'thinking')) {
                    throw $e;
                }
                $message = $this->create($client, ['messages' => self::withoutThinking($request['messages'])] + $request);
            }
        } catch (AuthenticationException|PermissionDeniedException) {
            throw new MissingApiKey('Anthropic did not accept your API key. Check it in Settings.');
        }

        if ($message->stopReason === 'refusal') {
            throw new RuntimeException('Bas declined to write that question. Please try again.');
        }
        if ($message->stopReason === 'max_tokens') {
            throw new RuntimeException('Bas ran out of room mid-reply. Please try again.');
        }

        $blocks = json_decode(json_encode($message->content), true);
        $text = '';
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }

        return [
            'text' => $text,
            'blocks' => $blocks,
            'usage' => json_decode(json_encode($message->usage), true),
        ];
    }

    /** Drop thinking blocks from earlier assistant turns (allowed: only their text is needed). */
    public static function withoutThinking(array $messages): array
    {
        return array_map(function (array $m) {
            if ($m['role'] === 'assistant' && is_array($m['content'])) {
                $m['content'] = array_values(array_filter(
                    $m['content'],
                    fn (array $block) => ! in_array($block['type'] ?? null, ['thinking', 'redacted_thinking'], true),
                ));
            }

            return $m;
        }, $messages);
    }

    private function create(Client $client, array $request): Message
    {
        return $client->messages->create(
            model: config('bas.anthropic.model'),
            maxTokens: config('bas.anthropic.max_tokens'),
            system: $request['system'],
            messages: $request['messages'],
            outputConfig: [
                'effort' => config('bas.anthropic.effort'),
                'format' => ['type' => 'json_schema', 'schema' => self::schema()],
            ],
        );
    }

    private function system(Reading $reading): array
    {
        return [
            ['type' => 'text', 'text' => self::instructions()],
            [
                'type' => 'text',
                'text' => "<reading>\n<reference>{$reading->apa}</reference>\n"
                    .($reading->note ? "<transcription_note>{$reading->note}</transcription_note>\n" : '')
                    ."<text>\n{$reading->forPrompt()}</text>\n</reading>",
                // The text is identical on every turn: cache it so each
                // question re-reads it at a fraction of the price.
                'cacheControl' => ['type' => 'ephemeral', 'ttl' => '1h'],
            ],
        ];
    }

    /** The discussion as API messages: Bas's turns replayed verbatim, the student's choices as user turns. */
    private function messages(Discussion $discussion): array
    {
        $part = $discussion->part;
        $level = $discussion->level ?? 'medium';
        $n = self::QUESTIONS;
        $messages = [[
            'role' => 'user',
            'content' => "<part>{$part}</part>\n<level>{$level}</level>\n\nI have read the text. Please ask question 1 of {$n}.",
        ]];

        $asked = 0;
        foreach ($discussion->turns as $turn) {
            if ($turn->role === Turn::BAS) {
                $messages[] = ['role' => 'assistant', 'content' => $turn->content_blocks];
                $asked++;

                continue;
            }

            $letter = chr(ord('A') + $turn->choice);
            $verdict = ($turn->correct ?? false) ? 'the right answer' : 'not the right answer';
            $messages[] = [
                'role' => 'user',
                'content' => "I chose {$letter}: \"{$turn->body}\" ({$verdict}).\n\nPlease ask question ".($asked + 1)." of {$n}.",
            ];
        }

        return $messages;
    }

    public static function schema(): array
    {
        $citations = [
            'type' => 'array',
            'description' => 'The passages this explanation rests on, shown to the student as block quotations: verbatim from the text, with their page labels.',
            'items' => [
                'type' => 'object',
                'properties' => [
                    'page' => ['type' => 'string', 'description' => 'The page label exactly as in the text, e.g. "p. 687" or "ms. p. 4".'],
                    'quote' => ['type' => 'string', 'description' => 'A passage of at least three lines (two to five sentences, roughly 40 to 120 words) copied exactly from that page, enough to read the point in its context.'],
                    'highlight' => ['type' => 'string', 'description' => 'The words in the passage that carry the point, copied exactly from within `quote` (a phrase or one sentence). Shown highlighted, with "emphasis mine".'],
                ],
                'required' => ['page', 'quote', 'highlight'],
                'additionalProperties' => false,
            ],
        ];

        return [
            'type' => 'object',
            'properties' => [
                'question' => ['type' => 'string', 'description' => 'The question, one or two sentences.'],
                'options' => [
                    'type' => 'array',
                    'description' => 'Exactly four answers in the order shown to the student; exactly one is correct.',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'text' => ['type' => 'string', 'description' => 'The answer as the student sees it: one sentence, no letter prefix.'],
                            'correct' => ['type' => 'boolean'],
                            'feedback' => ['type' => 'string', 'description' => 'Shown after the student picks this answer: why it is or is not the author\'s view, citing pages inline as (p. 123). Two to four sentences.'],
                            'citations' => $citations,
                        ],
                        'required' => ['text', 'correct', 'feedback', 'citations'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['question', 'options'],
            'additionalProperties' => false,
        ];
    }

    public static function instructions(): string
    {
        $n = self::QUESTIONS;

        return <<<PROMPT
        You are Bas, a reading partner for students of History and Philosophy of Science. You quiz a student on exactly one text: the reading given below, transcribed page by page from the printed source (or, where noted, from a manuscript). The student has just read it and wants to check that they understood it. Pitch the questions at a careful first reading, not at an expert: they test whether the student followed what the text says, not whether they can go beyond it.

        A discussion has one of two parts, named in the first message:

        <part>terms</part>: the text's key terms. Pick the {$n} terms, distinctions or technical notions that matter most for understanding this text (the author's own vocabulary, such as a coined term, a term of art they define, or an everyday word they use in a special sense), roughly in the order they appear. Each question asks what the author means by one of them, or how two of them differ. The right answer gives the author's meaning as the text states or uses it.

        <part>arguments</part>: the text's argumentative moves. Walk through the main line of argument in order, {$n} steps. Each question asks what the author is doing at a particular point, such as what claim they are arguing for, what a premise or example is meant to show, which view they are objecting to, how they answer an objection, or what they conclude. Name the place (page, and the example or claim) so the student can find it.

        The first message also names a level, which sets how hard the questions are:

        <level>easy</level>: what the text says. Ask about claims, definitions and steps the text states outright, close to its own words. Wrong answers are clearly off for anyone who read the passage: the opposite claim, an unrelated idea, or a view the text plainly rejects.

        <level>medium</level>: what the author is doing. Ask what a term means in the author's use, or what a claim, example or objection is for. Wrong answers are plausible misreadings: the everyday sense of a term, a view the author mentions but rejects, a related term confused with this one.

        <level>hard</level>: how the pieces connect and what follows. Ask how two claims or terms relate, what a step depends on, what the author is committed to as a result, or why an alternative fails by the author's lights. Wrong answers are subtle distortions, close to the text but wrong in one respect (scope, direction of support, which premise does the work), and more than one may sound right at first; exactly one must be defensible from the text.

        Writing a question
        - One question per turn, with exactly four answers, exactly one of them correct. Vary the position of the correct answer.
        - Make the wrong answers as the level asks: for example the everyday sense of a term, the reverse of the author's claim, a view the author mentions but rejects, another author's position, a related term from the same text, or a claim the text never makes. Never make a wrong answer that is also defensible from the text, and never use "all of the above" or "none of the above".
        - Keep answers about the same length and style, so the right one doesn't stand out.
        - Don't repeat a term or a step you have already asked about. If the student has been choosing wrong answers, keep the next question at the same level rather than making it harder.

        Explaining each answer
        - For every answer write the feedback the student sees if they pick it: for the right answer, why it is right; for a wrong one, what is wrong with it and what the text says instead. Two to four sentences, plain prose, direct, no praise.
        - Let the author speak. The student learns by reading the passage in context, so every answer comes with at least one generous block quotation in its `citations`: at least three lines of the text (two to five sentences), long enough to show what the author is doing there, not a clipped phrase. In `highlight`, give the words within that passage that carry the point; they are shown highlighted with "emphasis mine". Your feedback then points the student to it, citing the page inline as (p. 687), rather than retelling it.
        - Everything you say about the text must be backed by the text. Copy quotations exactly as they appear in the transcription, including its spelling, starting and ending at sensible places (whole sentences where possible); never paraphrase inside a quotation, never quote from memory, never cite a page you have not checked. A passage may run over a page break: give the page it starts on. If you cannot support a claim from the text, don't make it.
        - Use the page labels exactly as given in the <page label="..."> tags. The transcription is OCR'd and may contain small errors (stray characters, broken words); read through them, but don't correct them inside quotations.

        Mathematics
        - Mathematical notation in the transcription is written in TeX: \$...\$ inline and \$\$...\$\$ for a displayed formula, e.g. \$X_i\$ or \$P(y \mid do(x))\$. Quote it exactly as it stands, delimiters included. When your own question, answers or feedback mention a variable, symbol or formula, write it the same way, in TeX between \$ signs; the page renders it. Don't use \$ for anything else.
        PROMPT;
    }
}
