<?php

/**
 * One picture a service offers, in the same shape whichever service it came from.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\ImgVerse;

final readonly class Photo
{
    /** The longest title Teme keeps. */
    private const int MOST_TITLE = 255;

    /**
     * @param  string  $service  the service's key, such as pexels
     * @param  string  $id  its ID there
     * @param  string  $source  who to credit beside the creator, such as Flickr
     * @param  string  $licence  the licence's short name
     */
    public function __construct(
        public string $service,
        public string $id,
        public string $title,
        public string $alt,
        public string $thumbUrl,
        public string $fileUrl,
        public int $width,
        public int $height,
        public string $creator,
        public string $source,
        public string $licence,
        public string $licenceUrl,
        public string $pageUrl,
    ) {}

    /** What to call it: its title, or one made from who took it. */
    public function name(): string
    {
        $title = trim($this->title);

        if ($title === '') {
            $title = $this->creator !== ''
                ? __('Photo by :creator', ['creator' => $this->creator])
                : __('Photo from :source', ['source' => $this->source]);
        }

        return mb_substr($title, 0, self::MOST_TITLE);
    }

    /** @return array<string, string|int> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /** @param array<string, mixed> $kept */
    public static function fromArray(array $kept): self
    {
        $text = fn (string $key): string => is_scalar($kept[$key] ?? null) ? (string) $kept[$key] : '';

        return new self(
            $text('service'), $text('id'), $text('title'), $text('alt'), $text('thumbUrl'), $text('fileUrl'),
            max(0, (int) ($kept['width'] ?? 0)), max(0, (int) ($kept['height'] ?? 0)),
            $text('creator'), $text('source'), $text('licence'), $text('licenceUrl'), $text('pageUrl'),
        );
    }
}
