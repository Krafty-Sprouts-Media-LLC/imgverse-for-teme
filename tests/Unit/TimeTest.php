<?php

/**
 * How a tab shares out the 3 seconds Teme gives a search.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use KraftySprouts\ImgVerse\Photo;
use KraftySprouts\ImgVerse\PhotoPage;
use KraftySprouts\ImgVerse\Services\PhotoService;
use KraftySprouts\ImgVerse\Sources\PhotoTab;
use Teme\Testing\TemeTestCase;

uses(TemeTestCase::class);

it('gives the last service what is left, and leaves out one there is no time for', function (array $takes, array $given): void {
    $this->plugin(dirname(__DIR__, 2))->enable();
    $time = new class
    {
        public float $now = 0;

        /** @var list<int> */
        public array $given = [];
    };
    $service = fn (string $key, float $takes): PhotoService => new class($key, $takes, $time) implements PhotoService
    {
        public function __construct(private string $key, private float $takes, private object $time) {}

        public function key(): string
        {
            return $this->key;
        }

        public function ready(): bool
        {
            return true;
        }

        public function filters(): array
        {
            return [];
        }

        public function search(string $query, int $page, int $perPage, int $seconds): PhotoPage
        {
            $this->time->given[] = $seconds;
            $this->time->now += $this->takes;

            return new PhotoPage([Photo::fromArray(['service' => $this->key, 'id' => '1'])], false);
        }

        public function photo(string $id): Photo
        {
            return Photo::fromArray([]);
        }
    };
    $services = array_map($service, array_map(fn (int $n): string => "s{$n}", array_keys($takes)), $takes);
    $running = app('App\\Domain\\Plugins\\LoadedPlugins')->running()['krafty-sprouts/imgverse'];
    $built = $running->mediaSource('openverse');
    $part = fn (string $name): mixed => (new ReflectionProperty(PhotoTab::class, $name))->getValue($built);

    $page = (new PhotoTab($services, $part('cache'), $part('items'), $part('options'), fn (): float => $time->now))->search('sea', 1);

    expect($time->given)->toBe($given)->and($page->items)->toHaveCount(count($given));
})->with([
    'one alone' => [[0.5], [3]],
    'a quick one, then another' => [[0.4, 0.4], [1, 2]],
    'a slow one, then another' => [[1.0, 0.4], [1, 2]],
    'no time for the third' => [[1.0, 1.4, 0.2], [1, 1]],
]);
