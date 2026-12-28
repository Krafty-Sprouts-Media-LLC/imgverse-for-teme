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
use Teme\Contracts\Http\HttpAnswer;

final readonly class Pexels implements PhotoService
{
    private const string API = 'https://api.pexels.com/v1/';

    public function __construct(private Fetch $fetch, private Options $options) {}

    public function key(): string
    {
        return 'pexels';
    }

    public function name(): string
    {
        return 'Pexels';
    }

    public function ready(): bool
    {
        return $this->options->secret('pexels_key') !== '';
    }

    public function hasShape(string $shape): bool
    {
        return true;
    }

    public function filters(array $chosen): array
    {
        return array_filter(['orientation' => ['wide' => 'landscape', 'portrait' => 'portrait', 'square' => 'square'][$chosen['shape'] ?? ''] ?? '']);
    }

    public function request(string $query, int $page, int $perPage, array $filters): Request
    {
        return $this->ask('search', ['query' => $query, 'page' => $page, 'per_page' => $perPage] + $filters);
    }

    public function read(HttpAnswer $answer, int $page, int $perPage): PhotoPage
    {
        $data = Fetch::read($this->name(), $answer);
        $photos = array_map($this->map(...), array_values(array_filter((array) ($data['photos'] ?? []), is_array(...))));

        return new PhotoPage($photos, $page * $perPage < (int) ($data['total_results'] ?? 0));
    }

    public function photo(string $id): Photo
    {
        return $this->map($this->fetch->json($this->name(), $this->ask('photos/'.rawurlencode($id))));
    }

    /** @param array<string, string|int> $query */
    private function ask(string $path, array $query = []): Request
    {
        return Fetch::request(self::API.$path, $query, ['Authorization' => $this->options->secret('pexels_key')]);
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
