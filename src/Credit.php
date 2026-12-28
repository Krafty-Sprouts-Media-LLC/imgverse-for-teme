<?php

/**
 * The words that say who made a picture and how it may be used, cut to what Teme keeps.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\ImgVerse;

final class Credit
{
    private const int MOST_CREDIT = 255;

    private const int MOST_CAPTION = 2000;

    /** The creator and the service, such as "Ana Silva / Pexels". A long name is cut, never the service. */
    public static function line(Photo $photo): string
    {
        if ($photo->creator === '') {
            return mb_substr($photo->source, 0, self::MOST_CREDIT);
        }

        $end = ' / '.$photo->source;

        return mb_substr($photo->creator, 0, self::MOST_CREDIT - mb_strlen($end)).$end;
    }

    /** The licence's name with its address, which Creative Commons licences ask to be kept with the work. */
    public static function licence(Photo $photo): string
    {
        $whole = $photo->licenceUrl === '' ? $photo->licence : "{$photo->licence} ({$photo->licenceUrl})";

        return mb_strlen($whole) <= self::MOST_CREDIT ? $whole : mb_substr($photo->licence, 0, self::MOST_CREDIT);
    }

    /**
     * The caption in the site's chosen style.
     *
     * @param  string  $template  used by the custom style: {title}, {creator}, {source}, {license}, {license_url} and {url}
     */
    public static function caption(Photo $photo, string $style, string $template): string
    {
        $creator = $photo->creator !== '' ? $photo->creator : __('Unknown');

        $caption = match ($style) {
            'simple' => __('Photo by :creator', ['creator' => $creator]),
            'academic' => sprintf('"%s" (%s). %s. %s.', $photo->name(), $creator, $photo->source, $photo->licence),
            // All at once, so a placeholder inside a title is never filled.
            'custom' => strtr($template, [
                '{title}' => $photo->name(),
                '{creator}' => $creator,
                '{source}' => $photo->source,
                '{license}' => $photo->licence,
                '{license_url}' => $photo->licenceUrl,
                '{url}' => $photo->pageUrl,
            ]),
            default => __('Photo by :creator / :source', ['creator' => $creator, 'source' => $photo->source]),
        };

        return mb_substr(trim($caption), 0, self::MOST_CAPTION);
    }
}
