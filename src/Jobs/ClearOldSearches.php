<?php

/**
 * Removes kept search answers that are more than a day old.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\ImgVerse\Jobs;

use KraftySprouts\ImgVerse\SearchCache;
use Teme\Contracts\Jobs\JobContext;
use Teme\Contracts\Jobs\JobHandler;

final readonly class ClearOldSearches implements JobHandler
{
    public function __construct(private SearchCache $cache) {}

    public function handle(JobContext $context): void
    {
        $context->summary(__('Old searches removed: :count.', ['count' => $this->cache->clearOld()]));
    }
}
