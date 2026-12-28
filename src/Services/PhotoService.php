<?php

/**
 * An outside service that finds pictures. It writes the request and reads the
 * answer; sending is left to the tab, which asks several at once.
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
use Teme\Contracts\Http\HttpAnswer;

interface PhotoService
{
    /** Its short name, as in a picture's ID in the picker. */
    public function key(): string;

    /** Its name as people read it. */
    public function name(): string;

    /** Whether it can be asked: a service that needs a key has one. */
    public function ready(): bool;

    /** Whether it can search for this shape: wide, portrait, square, or '' for any. */
    public function hasShape(string $shape): bool;

    /**
     * What the person chose, and the site's own rules, as this service's own search terms.
     *
     * @param  array<string, string>  $chosen  by filter ID
     *
     * @return array<string, string>
     */
    public function filters(array $chosen): array;

    /**
     * The request for one page of what matches the words, counting from 1.
     *
     * @param  array<string, string>  $filters  from filters()
     */
    public function request(string $query, int $page, int $perPage, array $filters): Request;

    /**
     * The pictures in its answer to that request.
     *
     * @throws ServiceFailed
     */
    public function read(HttpAnswer $answer, int $page, int $perPage): PhotoPage;

    /**
     * One picture by its ID there.
     *
     * @throws ServiceFailed
     */
    public function photo(string $id): Photo;
}
