<?php

/**
 * Turns a service's refusal into a sentence an editor can act on.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.1.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\ImgVerse\Sources;

use KraftySprouts\ImgVerse\Services\PhotoService;
use KraftySprouts\ImgVerse\Services\ServiceFailed;
use Teme\Contracts\Media\MediaSourceUnavailable;

final class Trouble
{
    /** @param list<PhotoService> $services those that could be searched with a key */
    public static function noKey(array $services): MediaSourceUnavailable
    {
        $names = array_map(fn (PhotoService $service): string => $service->name(), $services);
        $last = array_pop($names);

        return new MediaSourceUnavailable(__('Add a key for :services in IMGVerse’s settings to search here.', [
            'services' => $names === [] ? $last : __(':names or :last', ['names' => implode(', ', $names), 'last' => $last]),
        ]), inSettings: true);
    }

    public static function noShape(PhotoService $service): MediaSourceUnavailable
    {
        return new MediaSourceUnavailable(__(':service can’t search for that shape. Choose another.', ['service' => $service->name()]));
    }

    /**
     * What to throw for this failure: a sentence for something expected, or
     * the failure itself, for which Teme says the source didn't answer and
     * keeps a record.
     */
    public static function from(ServiceFailed $failure, PhotoService $service): MediaSourceUnavailable|ServiceFailed
    {
        $name = ['service' => $service->name()];

        // Openverse has no key to refuse: it, or what guards it, turned the request away.
        if ($service->key() === 'openverse') {
            return match ($failure->getCode()) {
                ServiceFailed::LIMIT_REACHED => new MediaSourceUnavailable(__('Openverse allows only a few searches a day, and today’s are used up. Try again tomorrow.')),
                // Gap: Openverse's guard refuses some hosts' networks, with a key too. Only a search
                // from the editor's browser would get through, which Teme doesn't offer
                // (https://github.com/temecms/teme/issues/2049).
                401, 403 => new MediaSourceUnavailable(__('Openverse blocks this site’s server, so it can’t be searched from here.')),
                ServiceFailed::GONE => new MediaSourceUnavailable(__(':service no longer has that picture.', $name)),
                default => $failure,
            };
        }

        return match ($failure->getCode()) {
            ServiceFailed::LIMIT_REACHED => new MediaSourceUnavailable(__(':service allows no more searches for now. Try again later.', $name)),
            ServiceFailed::KEY_REFUSED, 403 => new MediaSourceUnavailable(__(':service refused the key. Check it in IMGVerse’s settings.', $name), inSettings: true),
            ServiceFailed::GONE => new MediaSourceUnavailable(__(':service no longer has that picture.', $name)),
            default => $failure,
        };
    }
}
