<?php

/**
 * An outside service that finds pictures.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\ImgVerse\Services;

use KraftySprouts\ImgVerse\Photo;
use KraftySprouts\ImgVerse\PhotoPage;

interface PhotoService
{
    /** Its short name, as in a picture's ID in the picker. */
    public function key(): string;

    /** Whether it can be asked: a service that needs a key has one. */
    public function ready(): bool;

    /**
     * The settings that change what a search finds, so a kept answer is not used after they change.
     *
     * @return array<string, mixed>
     */
    public function filters(): array;

    /**
     * One page of what matches the words, counting from 1.
     *
     * @throws ServiceFailed
     */
    public function search(string $query, int $page, int $perPage, int $seconds): PhotoPage;

    /**
     * One picture by its ID there.
     *
     * @throws ServiceFailed
     */
    public function photo(string $id): Photo;
}
