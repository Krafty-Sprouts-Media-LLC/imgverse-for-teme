<?php

/**
 * A service gave no usable answer. Its message never holds a key or the words searched for.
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

final class ServiceFailed extends RuntimeException {}
