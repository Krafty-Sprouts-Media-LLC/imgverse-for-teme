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
use Teme\Contracts\Http\HttpAnswer;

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

    public function name(): string
    {
        return 'Pixabay';
    }

    public function ready(): bool
    {
        return $this->options->secret('pixabay_key') !== '';
    }

    /** Pixabay can't search for square pictures. */
    public function hasShape(string $shape): bool
    {
        return $shape !== 'square';
    }

    public function filters(array $chosen): array
    {
        return array_filter(['orientation' => ['wide' => 'horizontal', 'portrait' => 'vertical'][$chosen['shape'] ?? ''] ?? '']);
    }

    public function request(string $query, int $page, int $perPage, array $filters): Request
    {
        return $this->ask(['q' => mb_substr($query, 0, self::MOST_QUERY), 'page' => $page, 'per_page' => $perPage, 'image_type' => 'photo'] + $filters);
    }

    public function read(HttpAnswer $answer, int $page, int $perPage): PhotoPage
    {
        // Pixabay says a key is wrong with 400 and a line of text.
        if ($answer->status === 400 && str_contains($answer->body, 'API key')) {
            throw new ServiceFailed('Pixabay refused the key.', ServiceFailed::KEY_REFUSED);
        }

        $data = Fetch::read($this->name(), $answer);

        // totalHits is how many can be reached, at most 500; total is how many exist.
        return new PhotoPage($this->hits($data), $page * $perPage < (int) ($data['totalHits'] ?? 0));
    }

    public function photo(string $id): Photo
    {
        return $this->hits($this->fetch->json($this->name(), $this->ask(['id' => $id])))[0] ?? throw new ServiceFailed('Pixabay has no such picture.', ServiceFailed::GONE);
    }

    /** @param array<string, string|int> $query */
    private function ask(array $query): Request
    {
        return Fetch::request(self::API, ['key' => $this->options->secret('pixabay_key')] + $query);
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
