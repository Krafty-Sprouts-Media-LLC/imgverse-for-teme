<?php

/**
 * A service gave no usable answer. Its code is the HTTP status when there was one,
 * and its message never holds a key or the words searched for.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\ImgVerse\Services;

use RuntimeException;

final class ServiceFailed extends RuntimeException
{
    public const int KEY_REFUSED = 401;

    public const int GONE = 404;

    public const int LIMIT_REACHED = 429;
}
