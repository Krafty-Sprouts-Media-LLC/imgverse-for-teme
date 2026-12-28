<?php

/**
 * One request to a service, ready to send.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.1.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\ImgVerse\Services;

final readonly class Request
{
    /** @param array<string, string> $headers */
    public function __construct(public string $url, public array $headers) {}
}
