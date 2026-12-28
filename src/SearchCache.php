<?php

/**
 * Each service's answers, kept for a day: Pixabay asks for that, and it spares the services'
 * limits. The words searched for are kept only as part of a hash. The only class that uses the table.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\ImgVerse;

use Illuminate\Support\Facades\DB;
use KraftySprouts\ImgVerse\Services\PhotoService;

final readonly class SearchCache
{
    private const string TABLE = 'imgverse_searches';

    private const int HOURS = 24;

    /** The kept answer, or null when there is none or it is too old. */
    public function get(PhotoService $service, string $query, int $page, int $perPage): ?PhotoPage
    {
        $row = DB::table(self::TABLE)
            ->where('hash', $this->hash($service, $query, $page, $perPage))
            ->where('expires_at', '>', now())
            ->first();

        if ($row === null) {
            return null;
        }

        $photos = json_decode((string) $row->photos, true, flags: JSON_THROW_ON_ERROR);

        return new PhotoPage(array_map(Photo::fromArray(...), array_values($photos)), (bool) $row->more);
    }

    public function put(PhotoService $service, string $query, int $page, int $perPage, PhotoPage $answer): void
    {
        DB::table(self::TABLE)->upsert([[
            'hash' => $this->hash($service, $query, $page, $perPage),
            'photos' => json_encode(array_map(fn (Photo $photo): array => $photo->toArray(), $answer->photos), JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
            'more' => $answer->more,
            'expires_at' => now()->addHours(self::HOURS),
        ]], ['hash'], ['photos', 'more', 'expires_at']);
    }

    /** Removes the answers that are too old, and says how many. */
    public function clearOld(): int
    {
        return DB::table(self::TABLE)->where('expires_at', '<=', now())->delete();
    }

    private function hash(PhotoService $service, string $query, int $page, int $perPage): string
    {
        return hash('sha256', json_encode([$service->key(), $service->filters(), mb_strtolower($query), $page, $perPage], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
    }
}
