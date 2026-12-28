<?php

/**
 * Free pictures in Teme's media picker: a Stock photos tab, for Unsplash, Pexels and Pixabay, and an
 * Openverse tab.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\ImgVerse;

use InvalidArgumentException;
use KraftySprouts\ImgVerse\Jobs\ClearOldSearches;
use KraftySprouts\ImgVerse\Services\Fetch;
use KraftySprouts\ImgVerse\Services\OpenverseApi;
use KraftySprouts\ImgVerse\Services\Pexels;
use KraftySprouts\ImgVerse\Services\Pixabay;
use KraftySprouts\ImgVerse\Services\Unsplash;
use KraftySprouts\ImgVerse\Sources\Items;
use KraftySprouts\ImgVerse\Sources\PhotoTab;
use Teme\Contracts\Hooks\Hooks;
use Teme\Contracts\Http\OutboundHttp;
use Teme\Contracts\Http\OutboundTogether;
use Teme\Contracts\Jobs\PluginHasJobs;
use Teme\Contracts\Media\HasMediaSources;
use Teme\Contracts\Media\MediaSource;
use Teme\Contracts\Plugins\Plugin;
use Teme\Contracts\Settings\SecretReader;
use Teme\Contracts\Settings\SettingsReader;

final readonly class ImgVerse implements HasMediaSources, Plugin, PluginHasJobs
{
    private Options $options;

    private Fetch $fetch;

    public function __construct(
        OutboundHttp $http,
        private OutboundTogether $together,
        SettingsReader $settings,
        SecretReader $secrets,
    ) {
        $this->options = new Options($settings, $secrets);
        $this->fetch = new Fetch($http);
    }

    /** Listens to nothing. */
    public function register(Hooks $hooks): void {}

    public function mediaSource(string $sourceId): MediaSource
    {
        $services = match ($sourceId) {
            'stock-photos' => [new Pixabay($this->fetch, $this->options), new Unsplash($this->fetch, $this->options), new Pexels($this->fetch, $this->options)],
            'openverse' => [new OpenverseApi($this->fetch, $this->options)],
            default => throw new InvalidArgumentException("IMGVerse has no source named {$sourceId}."),
        };

        return new PhotoTab($services, $this->together, new SearchCache, new Items($this->options), $this->options);
    }

    public function jobs(): array
    {
        return [
            'clear-searches' => new ClearOldSearches(new SearchCache),
        ];
    }
}
