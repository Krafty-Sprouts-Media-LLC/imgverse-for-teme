<?php

/**
 * Turns pictures into what Teme's media picker shows and stores.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\ImgVerse\Sources;

use KraftySprouts\ImgVerse\Credit;
use KraftySprouts\ImgVerse\Options;
use KraftySprouts\ImgVerse\Photo;
use Teme\Contracts\Media\MediaSourceItem;
use Teme\Contracts\Media\MediaSourcePage;
use Teme\Contracts\Media\MediaSourcePick;

final readonly class Items
{
    private const int MOST_ALT = 1000;

    public function __construct(private Options $options) {}

    /** @param list<Photo> $photos */
    public function page(array $photos, bool $more): MediaSourcePage
    {
        return new MediaSourcePage(array_map(fn (Photo $photo): MediaSourceItem => new MediaSourceItem(
            $photo->service.':'.$photo->id,
            $photo->thumbUrl,
            $photo->name(),
            $photo->width,
            $photo->height,
            Credit::line($photo),
            $photo->licence,
        ), $photos), $more);
    }

    /**
     * What Teme stores. Teme itself remembers which picture became which file.
     *
     * Gap: the person can't change the file name, title, alt text or caption
     * first, so they are the service's own (https://github.com/temecms/teme/issues/1938).
     */
    public function pick(Photo $photo): MediaSourcePick
    {
        return new MediaSourcePick(
            $photo->fileUrl,
            $photo->name(),
            mb_substr($photo->alt, 0, self::MOST_ALT),
            $this->options->caption($photo),
            Credit::line($photo),
            Credit::licence($photo),
            $this->options->fileName($photo),
        );
    }
}
