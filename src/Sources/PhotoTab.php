<?php

/**
 * A tab in the media picker that searches one or more services and mixes what they find.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\ImgVerse\Sources;

use Closure;
use KraftySprouts\ImgVerse\Options;
use KraftySprouts\ImgVerse\Photo;
use KraftySprouts\ImgVerse\PhotoPage;
use KraftySprouts\ImgVerse\SearchCache;
use KraftySprouts\ImgVerse\Services\PhotoService;
use KraftySprouts\ImgVerse\Services\ServiceFailed;
use Teme\Contracts\Media\MediaSource;
use Teme\Contracts\Media\MediaSourcePage;
use Teme\Contracts\Media\MediaSourcePick;

final readonly class PhotoTab implements MediaSource
{
    /** What Teme gives a whole search, in seconds. */
    private const int BUDGET = 3;

    /** @var Closure(): float seconds on a clock that only goes forward */
    private Closure $clock;

    /**
     * @param  list<PhotoService>  $services  quickest first
     * @param  (Closure(): float)|null  $clock
     */
    public function __construct(private array $services, private SearchCache $cache, private Items $items, private Options $options, ?Closure $clock = null)
    {
        $this->clock = $clock ?? fn (): float => hrtime(true) / 1e9;
    }

    /**
     * Gap: a search gets only the words and the page, so the orientation,
     * collections and licence are the site's settings, not a choice beside
     * the search box (https://github.com/temecms/teme/issues/1289).
     */
    public function search(string $query, int $page): MediaSourcePage
    {
        $query = trim($query);
        $ready = array_values(array_filter($this->services, fn (PhotoService $service): bool => $service->ready()));

        // Gap: a tab can't say that no key is saved, so it shows Teme's
        // "nothing matches" (https://github.com/temecms/teme/issues/1290).
        if ($query === '' || $ready === []) {
            return new MediaSourcePage([], false);
        }

        $perPage = (int) ceil($this->options->perPage() / count($ready));
        $pages = [];

        foreach ($ready as $place => $service) {
            $pages[$place] = $this->cache->get($service, $query, $page, $perPage);
        }

        $failure = $this->askTheRest($ready, $pages, $query, $page, $perPage);
        $pages = array_values(array_filter($pages));

        if ($pages === [] && $failure !== null) {
            // Teme tells the person this source didn't answer.
            throw $failure;
        }

        return $this->items->page(self::mixed($pages), array_any($pages, fn (PhotoPage $each): bool => $each->more));
    }

    public function pick(string $id): MediaSourcePick
    {
        [$key, $theirs] = explode(':', $id, 2) + [1 => ''];

        // The ID comes from the browser, so its shape is checked before a service is asked.
        if (preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $theirs) === 1) {
            foreach ($this->services as $service) {
                if ($service->key() === $key) {
                    return $this->items->pick($service->photo($theirs));
                }
            }
        }

        throw new ServiceFailed('That is not one of this tab’s pictures.');
    }

    /**
     * Asks each service with no kept answer, and fills in its page. Returns
     * the last failure, if any; a service that fails leaves its page out.
     *
     * Gap: requests go one at a time inside Teme's 3 seconds, so each service
     * but the last gets 1 second, and one there is no time for is left out
     * (https://github.com/temecms/teme/issues/1292).
     *
     * @param  list<PhotoService>  $services
     * @param  array<int, PhotoPage|null>  $pages
     */
    private function askTheRest(array $services, array &$pages, string $query, int $page, int $perPage): ?ServiceFailed
    {
        $waiting = array_keys(array_filter($pages, is_null(...)));
        $started = ($this->clock)();
        $failure = null;

        foreach ($waiting as $place) {
            $left = (int) floor(self::BUDGET - (($this->clock)() - $started) + 0.05);

            if ($left < 1) {
                break;
            }

            try {
                $answer = $services[$place]->search($query, $page, $perPage, $place === end($waiting) ? $left : 1);
                $this->cache->put($services[$place], $query, $page, $perPage, $answer);
                $pages[$place] = $answer;
            } catch (ServiceFailed $failed) {
                $failure = $failed;
            }
        }

        return $failure;
    }

    /**
     * One picture from each service in turn.
     *
     * @param  list<PhotoPage>  $pages
     *
     * @return list<Photo>
     */
    private static function mixed(array $pages): array
    {
        $mixed = [];
        $longest = max([0, ...array_map(fn (PhotoPage $page): int => count($page->photos), $pages)]);

        for ($row = 0; $row < $longest; $row++) {
            foreach ($pages as $page) {
                if (isset($page->photos[$row])) {
                    $mixed[] = $page->photos[$row];
                }
            }
        }

        return $mixed;
    }
}
