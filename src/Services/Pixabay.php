<?php

/**
 * Pictures from Pixabay.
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

final readonly class Pixabay implements PhotoService
{
    private const string API = 'https://pixabay.com/api/';

    /** Pixabay refuses longer searches. */
    private const int MOST_QUERY = 100;

    public function __construct(private Fetch $fetch, private Options $options) {}

    public function key(): string
    {
        return 'pixabay';
    }

    public function ready(): bool
    {
        return $this->options->secret('pixabay_key') !== '';
    }

    public function filters(): array
    {
        return ['orientation' => $this->orientation()];
    }

    public function search(string $query, int $page, int $perPage, int $seconds): PhotoPage
    {
        $data = $this->ask([
            'q' => mb_substr($query, 0, self::MOST_QUERY),
            'page' => $page,
            'per_page' => $perPage,
            'image_type' => 'photo',
            'orientation' => $this->orientation(),
        ], $seconds);

        // totalHits is how many can be reached, at most 500; total is how many exist.
        return new PhotoPage($this->hits($data), $page * $perPage < (int) ($data['totalHits'] ?? 0));
    }

    public function photo(string $id): Photo
    {
        return $this->hits($this->ask(['id' => $id]))[0] ?? throw new ServiceFailed('Pixabay no longer has that picture.');
    }

    /** Pixabay has no square filter, so square asks for any. */
    private function orientation(): string
    {
        return match ($this->options->orientation()) {
            'landscape' => 'horizontal',
            'portrait' => 'vertical',
            default => 'all',
        };
    }

    /**
     * @param  array<string, string|int>  $query
     *
     * @return array<string, mixed>
     */
    private function ask(array $query, int $seconds = 5): array
    {
        return $this->fetch->json('Pixabay', self::API, ['key' => $this->options->secret('pixabay_key')] + $query, [], $seconds);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @return list<Photo>
     */
    private function hits(array $data): array
    {
        return array_map(fn (array $raw): Photo => Photo::fromArray([
            'service' => 'pixabay',
            'id' => $raw['id'] ?? '',
            // Pixabay gives tags and no title.
            'title' => $raw['tags'] ?? '',
            'alt' => $raw['tags'] ?? '',
            'thumbUrl' => $raw['webformatURL'] ?? $raw['previewURL'] ?? '',
            'fileUrl' => $raw['largeImageURL'] ?? $raw['webformatURL'] ?? '',
            'width' => $raw['imageWidth'] ?? 0,
            'height' => $raw['imageHeight'] ?? 0,
            'creator' => $raw['user'] ?? '',
            'source' => 'Pixabay',
            'licence' => 'Pixabay Content License',
            'licenceUrl' => 'https://pixabay.com/service/license-summary/',
            'pageUrl' => $raw['pageURL'] ?? '',
        ]), array_values(array_filter((array) ($data['hits'] ?? []), is_array(...))));
    }
}
