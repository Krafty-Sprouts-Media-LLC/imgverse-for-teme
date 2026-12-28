<?php

/**
 * Pictures from Unsplash. Its API guidelines ask that pictures load from its own
 * addresses. Teme's media picker copies a chosen picture into the library, and the
 * maintainer decided to offer Unsplash all the same (DECISIONS.md, D-03).
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\ImgVerse\Services;

use KraftySprouts\ImgVerse\Options;
use KraftySprouts\ImgVerse\Photo;
use KraftySprouts\ImgVerse\PhotoPage;
use Teme\Contracts\Http\HttpAnswer;

final readonly class Unsplash implements PhotoService
{
    private const string API = 'https://api.unsplash.com/';

    private const int MOST_PER_PAGE = 30;

    /** What Unsplash asks to be added to links back to it. */
    private const string REFERRAL = '?utm_source=imgverse&utm_medium=referral';

    public function __construct(private Fetch $fetch, private Options $options) {}

    public function key(): string
    {
        return 'unsplash';
    }

    public function name(): string
    {
        return 'Unsplash';
    }

    public function ready(): bool
    {
        return $this->options->secret('unsplash_key') !== '';
    }

    public function hasShape(string $shape): bool
    {
        return true;
    }

    public function filters(array $chosen): array
    {
        return array_filter(['orientation' => ['wide' => 'landscape', 'portrait' => 'portrait', 'square' => 'squarish'][$chosen['shape'] ?? ''] ?? '']);
    }

    public function request(string $query, int $page, int $perPage, array $filters): Request
    {
        return $this->ask(self::API.'search/photos', ['query' => $query, 'page' => $page, 'per_page' => min($perPage, self::MOST_PER_PAGE)] + $filters);
    }

    public function read(HttpAnswer $answer, int $page, int $perPage): PhotoPage
    {
        $data = Fetch::read($this->name(), $answer);
        $photos = array_map($this->map(...), array_values(array_filter((array) ($data['results'] ?? []), is_array(...))));

        return new PhotoPage($photos, $page < (int) ($data['total_pages'] ?? 0));
    }

    /** Asked for only when the picture is chosen, so Unsplash is told of a download, as it requires. */
    public function photo(string $id): Photo
    {
        $raw = $this->fetch->json($this->name(), $this->ask(self::API.'photos/'.rawurlencode($id)));
        $download = (string) (((array) ($raw['links'] ?? []))['download_location'] ?? '');

        if (! str_starts_with($download, self::API)) {
            throw new ServiceFailed('Unsplash gave no address to report the download to.');
        }

        $this->fetch->json($this->name(), $this->ask($download));

        return $this->map($raw);
    }

    /** @param array<string, string|int> $query */
    private function ask(string $url, array $query = []): Request
    {
        return Fetch::request($url, $query, ['Authorization' => 'Client-ID '.$this->options->secret('unsplash_key'), 'Accept-Version' => 'v1']);
    }

    /** @param array<string, mixed> $raw */
    private function map(array $raw): Photo
    {
        $files = (array) ($raw['urls'] ?? []);
        $page = (string) (((array) ($raw['links'] ?? []))['html'] ?? '');

        return Photo::fromArray([
            'service' => 'unsplash',
            'id' => $raw['id'] ?? '',
            'title' => $raw['description'] ?? $raw['alt_description'] ?? '',
            'alt' => $raw['alt_description'] ?? $raw['description'] ?? '',
            'thumbUrl' => $files['small'] ?? $files['thumb'] ?? '',
            'fileUrl' => $files['regular'] ?? $files['full'] ?? '',
            'width' => $raw['width'] ?? 0,
            'height' => $raw['height'] ?? 0,
            'creator' => ((array) ($raw['user'] ?? []))['name'] ?? '',
            'source' => 'Unsplash',
            'licence' => 'Unsplash License',
            'licenceUrl' => 'https://unsplash.com/license',
            'pageUrl' => $page === '' ? '' : $page.self::REFERRAL,
        ]);
    }
}
