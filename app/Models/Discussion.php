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
    protected $fillable = ['reading_slug', 'part', 'level', 'finished_at'];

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
        return $this->turns->where('role', Turn::BAS)->count();
    }

    public function partLabel(): string
    {
        return Tutor::PARTS[$this->part] ?? ucfirst($this->part);
    }

    public function levelLabel(): string
    {
        return Tutor::LEVELS[$this->level ?? 'medium'] ?? ucfirst($this->level);
    }

    /** The question waiting for an answer, if the last turn is Bas's. */
    /** Waiting for Bas to write the next question (shown as a typing indicator). */
    public function awaitingQuestion(): bool
    {
        return ! $this->isFinished() && $this->openQuestion() === null && $this->questionCount() < Tutor::QUESTIONS;
    }

    public function openQuestion(): ?Turn
    {
        $last = $this->turns->last();

        return $last?->role === Turn::BAS ? $last : null;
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
