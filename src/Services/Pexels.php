<?php

/**
 * Pictures from Pexels.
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

final readonly class Pexels implements PhotoService
{
    private const string API = 'https://api.pexels.com/v1/';

    public function __construct(private Fetch $fetch, private Options $options) {}

    public function key(): string
    {
        return 'pexels';
    }

    public function ready(): bool
    {
        return $this->options->secret('pexels_key') !== '';
    }

    public function filters(): array
    {
        return ['orientation' => $this->options->orientation()];
    }

    public function search(string $query, int $page, int $perPage, int $seconds): PhotoPage
    {
        $data = $this->ask('search', array_filter([
            'query' => $query,
            'page' => $page,
            'per_page' => $perPage,
            'orientation' => $this->options->orientation(),
        ], fn (string|int $value): bool => $value !== ''), $seconds);

        $photos = array_map($this->map(...), array_values(array_filter((array) ($data['photos'] ?? []), is_array(...))));

        return new PhotoPage($photos, $page * $perPage < (int) ($data['total_results'] ?? 0));
    }

    public function photo(string $id): Photo
    {
        return $this->map($this->ask('photos/'.rawurlencode($id)));
    }

    /**
     * @param  array<string, string|int>  $query
     *
     * @return array<string, mixed>
     */
    private function ask(string $path, array $query = [], int $seconds = 5): array
    {
        return $this->fetch->json('Pexels', self::API.$path, $query, ['Authorization' => $this->options->secret('pexels_key')], $seconds);
    }

    /** @param array<string, mixed> $raw */
    private function map(array $raw): Photo
    {
        $files = (array) ($raw['src'] ?? []);

        return Photo::fromArray([
            'service' => 'pexels',
            'id' => $raw['id'] ?? '',
            'title' => $raw['alt'] ?? '',
            'alt' => $raw['alt'] ?? '',
            'thumbUrl' => $files['medium'] ?? '',
            'fileUrl' => $files['large2x'] ?? $files['original'] ?? '',
            'width' => $raw['width'] ?? 0,
            'height' => $raw['height'] ?? 0,
            'creator' => $raw['photographer'] ?? '',
            'source' => 'Pexels',
            'licence' => 'Pexels License',
            'licenceUrl' => 'https://www.pexels.com/license/',
            'pageUrl' => $raw['url'] ?? '',
        ]);
    }
}
