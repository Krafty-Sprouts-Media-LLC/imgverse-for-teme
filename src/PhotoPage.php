<?php

/**
 * One page of a service's answer to a search.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\ImgVerse;

final readonly class PhotoPage
{
    /**
     * @param  list<Photo>  $photos
     * @param  bool  $more  whether a next page exists
     */
    public function __construct(public array $photos, public bool $more) {}
}
