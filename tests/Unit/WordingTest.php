<?php

/**
 * Credits, captions, licences and file names.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use Illuminate\Foundation\Testing\TestCase;
use KraftySprouts\ImgVerse\Credit;
use KraftySprouts\ImgVerse\FileName;
use KraftySprouts\ImgVerse\Photo;

foreach (['Photo', 'Credit', 'FileName'] as $class) {
    require_once dirname(__DIR__, 2)."/src/{$class}.php";
}

// Only the translator is needed, so no site is set up.
uses(TestCase::class);

/** @param array<string, mixed> $with */
function photo(array $with = []): Photo
{
    return Photo::fromArray($with + [
        'service' => 'openverse', 'id' => 'a1', 'title' => 'Harbour at dawn', 'alt' => 'Boats', 'thumbUrl' => 'https://api.openverse.org/t',
        'fileUrl' => 'https://live.staticflickr.com/3/4994679_2f1e196c3b_b.jpg', 'width' => 800, 'height' => 600, 'creator' => 'Ana Silva',
        'source' => 'Flickr', 'licence' => 'CC BY 2.0', 'licenceUrl' => 'https://creativecommons.org/licenses/by/2.0/', 'pageUrl' => 'https://www.flickr.com/p/1',
    ]);
}

it('credits the creator and the service', function (): void {
    expect(Credit::line(photo()))->toBe('Ana Silva / Flickr')
        ->and(Credit::line(photo(['creator' => ''])))->toBe('Flickr')
        ->and(mb_strlen(Credit::line(photo(['creator' => str_repeat('é', 400)]))))->toBeLessThanOrEqual(255)
        ->and(Credit::line(photo(['creator' => str_repeat('é', 400)])))->toEndWith(' / Flickr');
});

it('names the licence with its address', function (): void {
    expect(Credit::licence(photo()))->toBe('CC BY 2.0 (https://creativecommons.org/licenses/by/2.0/)')
        ->and(Credit::licence(photo(['licenceUrl' => ''])))->toBe('CC BY 2.0');
});

it('writes each caption style', function (string $style, string $expected): void {
    expect(Credit::caption(photo(), $style, '{title}, {creator}, {source}, {license}, {license_url}, {url}'))->toBe($expected);
})->with([
    ['simple', 'Photo by Ana Silva'],
    ['standard', 'Photo by Ana Silva / Flickr'],
    ['academic', '"Harbour at dawn" (Ana Silva). Flickr. CC BY 2.0.'],
    ['custom', 'Harbour at dawn, Ana Silva, Flickr, CC BY 2.0, https://creativecommons.org/licenses/by/2.0/, https://www.flickr.com/p/1'],
]);

it('never fills a placeholder found inside a title', function (): void {
    expect(Credit::caption(photo(['title' => 'A {creator} sign']), 'custom', '{title}'))->toBe('A {creator} sign');
});

it('gives a picture without a title one', function (): void {
    expect(photo(['title' => ' '])->name())->toBe('Photo by Ana Silva')
        ->and(photo(['title' => '', 'creator' => ''])->name())->toBe('Photo from Flickr')
        ->and(mb_strlen(photo(['title' => str_repeat('a', 900)])->name()))->toBe(255);
});

it('names the file', function (array $with, string $naming, string $expected): void {
    expect(FileName::for(photo($with), $naming))->toBe($expected);
})->with([
    'from the title' => [[], 'title', 'harbour-at-dawn.jpg'],
    'accents' => [['title' => 'Église à Québec'], 'title', 'eglise-a-quebec.jpg'],
    'nothing usable' => [['title' => '***'], 'title', 'openverse-a1.jpg'],
    'as it was' => [[], 'original', '4994679_2f1e196c3b_b.jpg'],
    'an address that is not a picture name' => [['fileUrl' => 'https://images.nypl.org/index.php?id=1&t=w'], 'original', 'harbour-at-dawn.jpg'],
    'a query after the name' => [['fileUrl' => 'https://images.pexels.com/photos/1/pexels-photo-1.jpeg?auto=compress'], 'original', 'pexels-photo-1.jpeg'],
]);

it('survives being kept and read back', function (): void {
    expect(Photo::fromArray(photo()->toArray()))->toEqual(photo());
});
