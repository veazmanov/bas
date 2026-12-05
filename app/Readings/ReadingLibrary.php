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
                hidden: (bool) ($r['hidden'] ?? false),
            )]);
    }

    public function find(string $slug): ?Reading
    {
        return $this->all()->get($slug);
    }

    /**
     * The readings to list, grouped by week. Hidden readings (superseded
     * versions) are left out but still found by slug, so old discussions of
     * them still open.
     *
     * @return Collection<int, Collection<string, Reading>>
     */
    public function byWeek(): Collection
    {
        return $this->all()->reject(fn (Reading $r) => $r->hidden)->groupBy(fn (Reading $r) => $r->week, preserveKeys: true);
    }
}
