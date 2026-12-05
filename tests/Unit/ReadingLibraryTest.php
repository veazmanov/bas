<?php

use App\Readings\ReadingLibrary;

it('leaves hidden readings out of the list but still finds them', function () {
    $dir = sys_get_temp_dir().'/bas-library-'.uniqid();
    mkdir($dir);
    $entry = fn (string $slug, array $extra = []) => [
        'slug' => $slug, 'course' => 'pos-2', 'week' => 4, 'week_title' => 'Realism', 'author' => 'Ismael',
        'title' => $slug, 'year' => '2018', 'apa' => 'Ismael.', 'file' => null, ...$extra,
    ];
    file_put_contents($dir.'/readings.json', json_encode(['readings' => [
        $entry('ismael-2014', ['hidden' => true]),
        $entry('ismael-2018'),
    ]]));

    $library = new ReadingLibrary($dir, $dir);

    expect($library->byWeek()[4]->keys()->all())->toBe(['ismael-2018'])
        ->and($library->find('ismael-2014')?->hidden)->toBeTrue();
});
