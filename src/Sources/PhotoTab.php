<?php

/**
 * A tab in the media picker that searches one or more services at once and mixes what they find.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\ImgVerse\Sources;

use KraftySprouts\ImgVerse\Options;
use KraftySprouts\ImgVerse\Photo;
use KraftySprouts\ImgVerse\PhotoPage;
use KraftySprouts\ImgVerse\SearchCache;
use KraftySprouts\ImgVerse\Services\PhotoService;
use KraftySprouts\ImgVerse\Services\ServiceFailed;
use Teme\Contracts\Http\HttpAnswer;
use Teme\Contracts\Http\OutboundTogether;
use Teme\Contracts\Media\FiltersMediaSource;
use Teme\Contracts\Media\MediaSourcePage;
use Teme\Contracts\Media\MediaSourcePick;
use Teme\Contracts\Media\MediaSourceUnavailable;

final readonly class PhotoTab implements FiltersMediaSource
{
    /**
     * How long several services have, in seconds: inside Teme's 3 for a whole
     * search, so a slow one is left out and the others still show.
     */
    private const int TOGETHER = 2;

    /**
     * How long one service has alone, when there is nothing else to show.
     *
     * Gap: this is all Teme gives a search, and Openverse often needs about
     * as long (https://github.com/temecms/teme/issues/1937).
     */
    private const int ALONE = 3;

    /** @param list<PhotoService> $services */
    public function __construct(private array $services, private OutboundTogether $http, private SearchCache $cache, private Items $items, private Options $options) {}

    public function search(string $query, int $page): MediaSourcePage
    {
        return $this->searchFiltered($query, $page, []);
    }

    /** @since 1.1.0 */
    public function searchFiltered(string $query, int $page, array $filters): MediaSourcePage
    {
        $query = trim($query);
        $services = $this->toAsk($filters);

        if ($query === '') {
            return new MediaSourcePage([], false);
        }

        $perPage = (int) ceil($this->options->perPage() / count($services));
        $terms = array_map(fn (PhotoService $service): array => $service->filters($filters), $services);
        $pages = [];

        foreach ($services as $place => $service) {
            $pages[$place] = $this->cache->get($service, $query, $page, $perPage, $terms[$place]);
        }

        $failures = $this->askTheRest($services, $pages, $terms, $query, $page, $perPage);
        $found = array_values(array_filter($pages));

        if ($found === [] && $failures !== []) {
            throw Trouble::from(reset($failures), $services[key($failures)]);
        }

        return $this->items->page(self::mixed($found), array_any($found, fn (PhotoPage $each): bool => $each->more));
    }

    public function pick(string $id): MediaSourcePick
    {
        [$key, $theirs] = explode(':', $id, 2) + [1 => ''];
        $service = array_find($this->services, fn (PhotoService $each): bool => $each->key() === $key);

        // The ID comes from the browser, so its shape is checked before a service is asked.
        if ($service === null || preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $theirs) !== 1) {
            throw new ServiceFailed('That is not one of this tab’s pictures.');
        }

        if (! $service->ready()) {
            throw Trouble::noKey([$service]);
        }

        try {
            return $this->items->pick($service->photo($theirs));
        } catch (ServiceFailed $failure) {
            throw Trouble::from($failure, $service);
        }
    }

    /**
     * The services this search goes to: the one chosen, or all, less those
     * with no key or without the shape.
     *
     * @param  array<string, string>  $filters
     *
     * @return non-empty-list<PhotoService>
     *
     * @throws MediaSourceUnavailable when none is left, with why
     */
    private function toAsk(array $filters): array
    {
        $chosen = array_values(array_filter($this->services, fn (PhotoService $service): bool => ($filters['service'] ?? $service->key()) === $service->key()));
        $ready = array_values(array_filter($chosen, fn (PhotoService $service): bool => $service->ready()));

        if ($ready === []) {
            throw Trouble::noKey($chosen);
        }

        $able = array_values(array_filter($ready, fn (PhotoService $service): bool => $service->hasShape($filters['shape'] ?? '')));

        return $able === [] ? throw Trouble::noShape($ready[0]) : $able;
    }

    /**
     * Asks every service with no kept answer, all at the same time, and fills
     * in its page. One that fails leaves its page out.
     *
     * @param  list<PhotoService>  $services
     * @param  array<int, PhotoPage|null>  $pages
     * @param  list<array<string, string>>  $terms
     *
     * @return array<int, ServiceFailed> by the service's place
     */
    private function askTheRest(array $services, array &$pages, array $terms, string $query, int $page, int $perPage): array
    {
        $urls = [];
        $headers = [];

        foreach (array_keys(array_filter($pages, is_null(...))) as $place) {
            $request = $services[$place]->request($query, $page, $perPage, $terms[$place]);
            $urls[$place] = $request->url;
            $headers[$place] = $request->headers;
        }

        if ($urls === []) {
            return [];
        }

        $answers = $this->http->getTogether($urls, $headers, count($services) > 1 ? self::TOGETHER : self::ALONE);
        $failures = [];

        foreach (array_keys($urls) as $place) {
            $answer = $answers[$place];

            try {
                $pages[$place] = $answer instanceof HttpAnswer
                    ? $services[$place]->read($answer, $page, $perPage)
                    : throw new ServiceFailed($services[$place]->name().': '.$answer->getMessage());
                $this->cache->put($services[$place], $query, $page, $perPage, $terms[$place], $pages[$place]);
            } catch (ServiceFailed $failure) {
                $failures[$place] = $failure;
            }
        }

        return $failures;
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
