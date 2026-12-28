<?php

/**
 * Writes requests to services, sends one, and reads their JSON.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\ImgVerse\Services;

use Teme\Contracts\Http\AnswerTooLarge;
use Teme\Contracts\Http\HostRefused;
use Teme\Contracts\Http\HttpAnswer;
use Teme\Contracts\Http\OutboundHttp;
use Teme\Contracts\Http\RequestFailed;

final readonly class Fetch
{
    /** Names the plugin, as services ask of automated clients, and never the site. */
    public const string CLIENT = 'IMGVerse-Teme/1.1 (+https://kraftysprouts.com/imgverse)';

    public function __construct(private OutboundHttp $http) {}

    /**
     * @param  array<string, string|int>  $query
     * @param  array<string, string>  $headers
     */
    public static function request(string $url, array $query = [], array $headers = []): Request
    {
        return new Request(
            $query === [] ? $url : $url.'?'.http_build_query($query, encoding_type: PHP_QUERY_RFC3986),
            $headers + ['Accept' => 'application/json', 'User-Agent' => self::CLIENT],
        );
    }

    /**
     * Sends one request and reads its answer.
     *
     * @return array<string, mixed>
     *
     * @throws ServiceFailed
     */
    public function json(string $service, Request $request): array
    {
        try {
            $answer = $this->http->get($request->url, $request->headers);
        } catch (HostRefused|AnswerTooLarge|RequestFailed $failure) {
            throw new ServiceFailed("{$service}: {$failure->getMessage()}");
        }

        return self::read($service, $answer);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ServiceFailed
     */
    public static function read(string $service, HttpAnswer $answer): array
    {
        $data = json_decode($answer->body, true);

        if ($answer->status !== 200 || ! is_array($data)) {
            throw new ServiceFailed("{$service} answered {$answer->status}.", $answer->status);
        }

        return $data;
    }
}
