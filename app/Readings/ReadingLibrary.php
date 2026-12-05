<?php

namespace App\Readings;

use Illuminate\Support\Collection;

class ReadingLibrary
{
    /** @var Collection<string, Reading>|null */
    private ?Collection $readings = null;

    public function __construct(private readonly string $path, private readonly string $textsPath) {}

    /** @return Collection<string, Reading> keyed by slug, in syllabus order */
    public function all(): Collection
    {
        return $this->readings ??= collect(json_decode(file_get_contents($this->path.'/readings.json'), true)['readings'])
            ->mapWithKeys(fn (array $r) => [$r['slug'] => new Reading(
                slug: $r['slug'],
                week: $r['week'],
                weekTitle: $r['week_title'],
                author: $r['author'],
                title: $r['title'],
                year: (string) $r['year'],
                apa: $r['apa'],
                note: $r['note'] ?? null,
                path: ($r['file'] ?? null) ? $this->textsPath.'/'.$r['file'] : null,
            )]);
    }

    public function find(string $slug): ?Reading
    {
        return $this->all()->get($slug);
    }

    /** @return Collection<int, Collection<string, Reading>> grouped by week */
    public function byWeek(): Collection
    {
        return $this->all()->groupBy(fn (Reading $r) => $r->week, preserveKeys: true);
    }
}
