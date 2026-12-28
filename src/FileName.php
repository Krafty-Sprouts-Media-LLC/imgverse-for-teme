<?php

/**
 * The name a picture's file is stored under.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\ImgVerse;

final class FileName
{
    private const array EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'];

    /** @param string $naming "title", or "original" to keep the service's own name when it has one */
    public static function for(Photo $photo, string $naming): string
    {
        $original = basename((string) parse_url($photo->fileUrl, PHP_URL_PATH));
        $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $isPicture = in_array($extension, self::EXTENSIONS, true);

        if ($naming === 'original' && $isPicture) {
            return $original;
        }

        // Teme works out the real type from the file itself, so jpg here is only a name.
        return self::slug($photo).'.'.($isPicture ? $extension : 'jpg');
    }

    private static function slug(Photo $photo): string
    {
        $plain = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $photo->name());
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $plain === false ? '' : $plain), '-');

        return $slug === '' ? $photo->service.'-'.$photo->id : rtrim(substr($slug, 0, 80), '-');
    }
}
