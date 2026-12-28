<?php

/**
 * Pictures under Creative Commons licences and in the public domain, from Openverse.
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

final readonly class OpenverseApi implements PhotoService
{
    public const string API = 'https://api.openverse.org/v1/';

    /** The most Openverse gives a search without a key. */
    private const int MOST_PER_PAGE = 20;

    /**
     * Each collection offered: its name to credit, and the host its files are on.
     *
     * Two are left out until Teme can fetch their files:
     * - Wikimedia Commons refuses Teme's download, which doesn't name the client
     *   (https://github.com/temecms/teme/issues/1295);
     * - The Met redirects to a second host, which Teme doesn't follow
     *   (https://github.com/temecms/teme/issues/1296).
     */
    private const array SOURCES = [
        'flickr' => ['Flickr', 'live.staticflickr.com'],
        'inaturalist' => ['iNaturalist', 'inaturalist-open-data.s3.amazonaws.com'],
        'nypl' => ['New York Public Library', 'images.nypl.org'],
        'rawpixel' => ['Rawpixel', 'images.rawpixel.com'],
    ];

    public function __construct(private Fetch $fetch, private Options $options) {}

    public function key(): string
    {
        return 'openverse';
    }

    /**
     * Openverse answers without a key, for about 10 searches a day.
     *
     * Gap: a key gives an access token that lasts for hours, and Teme's store
     * for one can't be asked for (https://github.com/temecms/teme/issues/1316).
     * The code for it waits in docs/waiting/openverse-key.
     */
    public function ready(): bool
    {
        return true;
    }

    public function filters(): array
    {
        return array_filter([
            'source' => implode(',', $this->sources()),
            'license_type' => $this->options->commercialOnly() ? 'commercial' : '',
            'aspect_ratio' => ['landscape' => 'wide', 'portrait' => 'tall', 'square' => 'square'][$this->options->orientation()] ?? '',
        ]);
    }

    public function search(string $query, int $page, int $perPage, int $seconds): PhotoPage
    {
        $data = $this->ask('images/', ['q' => $query, 'page' => $page, 'page_size' => min($perPage, self::MOST_PER_PAGE)] + $this->filters(), $seconds);
        $photos = array_map($this->map(...), array_values(array_filter((array) ($data['results'] ?? []), is_array(...))));

        return new PhotoPage(array_values(array_filter($photos, $this->reachable(...))), $page < (int) ($data['page_count'] ?? 0));
    }

    public function photo(string $id): Photo
    {
        return $this->map($this->ask('images/'.rawurlencode($id).'/'));
    }

    /** @return list<string> */
    private function sources(): array
    {
        $known = array_keys(self::SOURCES);
        $chosen = array_values(array_intersect($known, $this->options->openverseSources()));

        return $chosen === [] ? $known : $chosen;
    }

    /**
     * @param  array<string, string|int>  $query
     *
     * @return array<string, mixed>
     */
    private function ask(string $path, array $query = [], int $seconds = 5): array
    {
        return $this->fetch->json('Openverse', self::API.$path, $query, [], $seconds);
    }

    /** Whether Teme may fetch its file: over https, from its collection's own host. */
    private function reachable(Photo $photo): bool
    {
        return parse_url($photo->fileUrl, PHP_URL_SCHEME) === 'https'
            && in_array(parse_url($photo->fileUrl, PHP_URL_HOST), array_column(self::SOURCES, 1), true);
    }

    /** @param array<string, mixed> $raw */
    private function map(array $raw): Photo
    {
        $source = (string) ($raw['source'] ?? '');

        return Photo::fromArray([
            'service' => 'openverse',
            'id' => $raw['id'] ?? '',
            'title' => $raw['title'] ?? '',
            'alt' => $raw['title'] ?? '',
            'thumbUrl' => $raw['thumbnail'] ?? '',
            'fileUrl' => $raw['url'] ?? '',
            'width' => $raw['width'] ?? 0,
            'height' => $raw['height'] ?? 0,
            'creator' => $raw['creator'] ?? '',
            'source' => self::SOURCES[$source][0] ?? ucfirst($source),
            'licence' => self::licence((string) ($raw['license'] ?? ''), (string) ($raw['license_version'] ?? '')),
            'licenceUrl' => $raw['license_url'] ?? '',
            'pageUrl' => $raw['foreign_landing_url'] ?? '',
        ]);
    }

    private static function licence(string $code, string $version): string
    {
        return trim(match ($code) {
            '' => '',
            'cc0' => 'CC0',
            'pdm' => 'Public Domain Mark',
            default => 'CC '.strtoupper($code),
        }.' '.$version);
    }
}
