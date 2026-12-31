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
use Teme\Contracts\Http\HttpAnswer;

final readonly class OpenverseApi implements PhotoService
{
    private const string API = 'https://api.openverse.org/v1/';

    /** The most Openverse gives a search without a key. */
    private const int MOST_PER_PAGE = 20;

    /**
     * Each collection offered: its name to credit, and the host its files are on.
     * A new one needs its host in the manifest, which sites agree to again.
     */
    private const array SOURCES = [
        'flickr' => ['Flickr', 'live.staticflickr.com'],
        'inaturalist' => ['iNaturalist', 'inaturalist-open-data.s3.amazonaws.com'],
        'nypl' => ['New York Public Library', 'images.nypl.org'],
        'rawpixel' => ['Rawpixel', 'images.rawpixel.com'],
    ];

    /** Openverse's codes for the licences that allow each use. */
    private const array LICENCES = [
        'any' => ['by', 'by-sa', 'by-nc', 'by-nd', 'by-nc-sa', 'by-nc-nd', 'cc0', 'pdm'],
        'commercial' => ['by', 'by-sa', 'by-nd', 'cc0', 'pdm'],
        'changeable' => ['by', 'by-sa', 'by-nc', 'by-nc-sa', 'cc0', 'pdm'],
        'public-domain' => ['cc0', 'pdm'],
    ];

    public function __construct(private Fetch $fetch, private Options $options) {}

    public function key(): string
    {
        return 'openverse';
    }

    public function name(): string
    {
        return 'Openverse';
    }

    /** Openverse answers without a key, for about 10 searches a day. A key wouldn't get past its block on some hosts, so none is used. */
    public function ready(): bool
    {
        return true;
    }

    public function hasShape(string $shape): bool
    {
        return true;
    }

    /** A person's choices narrow the search within what the site allows, and never past it. */
    public function filters(array $chosen): array
    {
        $rule = $this->options->commercialOnly() ? self::LICENCES['commercial'] : self::LICENCES['any'];
        $licences = array_values(array_intersect($rule, self::LICENCES[$chosen['licence'] ?? 'any'] ?? self::LICENCES['any']));

        return array_filter([
            'source' => isset(self::SOURCES[$chosen['collection'] ?? '']) ? $chosen['collection'] : implode(',', array_keys(self::SOURCES)),
            'license' => $licences === self::LICENCES['any'] ? '' : implode(',', $licences),
            'aspect_ratio' => ['wide' => 'wide', 'portrait' => 'tall', 'square' => 'square'][$chosen['shape'] ?? ''] ?? '',
        ]);
    }

    public function request(string $query, int $page, int $perPage, array $filters): Request
    {
        return Fetch::request(self::API.'images/', ['q' => $query, 'page' => $page, 'page_size' => min($perPage, self::MOST_PER_PAGE)] + $filters);
    }

    public function read(HttpAnswer $answer, int $page, int $perPage): PhotoPage
    {
        $data = Fetch::read($this->name(), $answer);
        $photos = array_map($this->map(...), array_values(array_filter((array) ($data['results'] ?? []), is_array(...))));

        return new PhotoPage(array_values(array_filter($photos, $this->reachable(...))), $page < (int) ($data['page_count'] ?? 0));
    }

    public function photo(string $id): Photo
    {
        return $this->map($this->fetch->json($this->name(), Fetch::request(self::API.'images/'.rawurlencode($id).'/')));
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
