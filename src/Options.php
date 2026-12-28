<?php

/**
 * The plugin's settings, read each time they are asked for.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\ImgVerse;

use Teme\Contracts\Settings\SecretReader;
use Teme\Contracts\Settings\SettingsReader;

final readonly class Options
{
    public const string GROUP = 'plugin.imgverse';

    public function __construct(private SettingsReader $settings, private SecretReader $secrets) {}

    public function secret(string $key): string
    {
        return trim((string) $this->secrets->secret(self::GROUP, $key));
    }

    public function perPage(): int
    {
        return max(10, min(40, $this->settings->int(self::GROUP, 'results_per_page')));
    }

    /** "landscape", "portrait", "square", or '' for any. */
    public function orientation(): string
    {
        $chosen = $this->settings->string(self::GROUP, 'orientation');

        return $chosen === 'any' ? '' : $chosen;
    }

    /** @return list<string> */
    public function openverseSources(): array
    {
        return $this->settings->stringList(self::GROUP, 'openverse_sources');
    }

    public function commercialOnly(): bool
    {
        return $this->settings->string(self::GROUP, 'openverse_licence') !== 'any';
    }

    public function caption(Photo $photo): string
    {
        if (! $this->settings->bool(self::GROUP, 'caption_on')) {
            return '';
        }

        return Credit::caption($photo, $this->settings->string(self::GROUP, 'caption_style'), $this->settings->string(self::GROUP, 'caption_template'));
    }

    public function fileName(Photo $photo): string
    {
        return FileName::for($photo, $this->settings->string(self::GROUP, 'file_name'));
    }
}
