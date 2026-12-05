<?php

namespace App\Models;

use App\Bas\Tutor;
use App\Readings\Reading;
use App\Readings\ReadingLibrary;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Discussion extends Model
{
    protected $fillable = ['reading_slug', 'part', 'level', 'mode', 'finished_at'];

    protected function casts(): array
    {
        return ['finished_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function turns(): HasMany
    {
        return $this->hasMany(Turn::class)->orderBy('id');
    }

    public function reading(): ?Reading
    {
        return app(ReadingLibrary::class)->find($this->reading_slug);
    }

    public function isFinished(): bool
    {
        return $this->finished_at !== null;
    }

    public function questionCount(): int
    {
        return $this->turns->where('role', Turn::BAS)->filter(fn (Turn $t) => filled($t->question))->count();
    }

    public function partLabel(): string
    {
        return Tutor::PARTS[$this->part] ?? ucfirst($this->part);
    }

    public function isFree(): bool
    {
        return $this->mode === 'free';
    }

    /** A free discussion: the student asks, Ibid answers from the text; no count, no score, ends when the student ends it. */
    public function isOpenEnded(): bool
    {
        return $this->part === 'discussion';
    }

    /** Part, level and mode for lists and headers, e.g. "Terms · Hard · Free answer". */
    public function settingsLabel(): string
    {
        return implode(' · ', array_filter([
            $this->partLabel(),
            $this->isOpenEnded() ? null : $this->levelLabel(),
            $this->isOpenEnded() ? null : $this->modeLabel(),
        ]));
    }

    /** "finished, 3 of 5 right", "finished" or "in progress". */
    public function statusLabel(): string
    {
        if (! $this->isFinished()) {
            return 'in progress';
        }

        $answered = $this->turns->where('role', Turn::STUDENT)->count();

        return $this->isOpenEnded() || $answered === 0
            ? 'finished'
            : 'finished, '.$this->score().' of '.$answered.' right';
    }

    public function modeLabel(): string
    {
        return Tutor::MODES[$this->mode ?? 'choice'] ?? ucfirst($this->mode);
    }

    public function levelLabel(): string
    {
        return Tutor::LEVELS[$this->level ?? 'easy'] ?? ucfirst($this->level);
    }

    /**
     * Waiting on Ibid (shown as a typing indicator): for the next question,
     * with free answers for his assessment of the last answer, and in a free
     * discussion for his answer to the student's question.
     */
    public function awaitingQuestion(): bool
    {
        if ($this->isFinished() || $this->openQuestion() !== null) {
            return false;
        }

        if ($this->isOpenEnded()) {
            return $this->turns->last()?->role === Turn::STUDENT;
        }

        return $this->isFree()
            ? $this->turns->isEmpty() || $this->turns->last()->role === Turn::STUDENT
            : $this->questionCount() < Tutor::QUESTIONS;
    }

    /** The question waiting for an answer, if the last turn is Ibid's and asks one. */
    public function openQuestion(): ?Turn
    {
        $last = $this->turns->last();

        return $last?->role === Turn::BAS && filled($last->question) ? $last : null;
    }

    /** In a free discussion: Ibid has answered (or not been asked yet), so the student can ask. */
    public function canAsk(): bool
    {
        return $this->isOpenEnded() && ! $this->isFinished() && ! $this->awaitingQuestion();
    }

    public function partlyCount(): int
    {
        return $this->turns->where('role', Turn::STUDENT)->where('verdict', 'partly')->count();
    }

    /** Questions the student said they didn't know: not graded. */
    public function unsureCount(): int
    {
        return $this->turns->where('role', Turn::STUDENT)->where('verdict', Turn::UNSURE)->count();
    }

    public function score(): int
    {
        return $this->turns->where('role', Turn::STUDENT)->where('correct', true)->count();
    }

    /**
     * Pages worth rereading: where the right answers to missed questions are.
     *
     * @return list<string>
     */
    public function pagesToReread(): array
    {
        $pages = [];
        $turns = $this->turns->values();

        if ($this->isFree()) {
            // Ibid's assessment follows each answer; take its pages unless the answer was right.
            foreach ($turns as $i => $turn) {
                $answer = $turns[$i - 1] ?? null;
                if ($turn->role === Turn::BAS && $answer?->role === Turn::STUDENT && $answer->verdict !== 'right') {
                    foreach ($turn->citations ?? [] as $c) {
                        if ($c['verified']) {
                            $pages[] = $c['page'];
                        }
                    }
                }
            }
            $pages = array_values(array_unique($pages));
            natsort($pages);

            return array_values($pages);
        }

        foreach ($turns as $i => $turn) {
            $answer = $turns[$i + 1] ?? null;
            if ($turn->role !== Turn::BAS || ! $answer || $answer->correct) {
                continue;
            }
            foreach ($turn->options ?? [] as $option) {
                if ($option['correct']) {
                    foreach ($option['citations'] as $c) {
                        if ($c['verified']) {
                            $pages[] = $c['page'];
                        }
                    }
                }
            }
        }

        $pages = array_values(array_unique($pages));
        natsort($pages);

        return array_values($pages);
    }
}
