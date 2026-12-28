<?php

/**
 * The clearing of old searches.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Teme\Testing\TemeTestCase;

uses(TemeTestCase::class);

beforeEach(function (): void {
    $this->outbound();
    $this->plugin = $this->plugin(dirname(__DIR__))->enable();
});

it('clears only old searches', function (): void {
    $row = fn (string $hash, $ends): array => ['hash' => $hash, 'photos' => '[]', 'more' => false, 'expires_at' => $ends];
    DB::table('imgverse_searches')->insert([$row('old', now()->subMinute()), $row('new', now()->addHour())]);
    $this->plugin->runJob('clear-searches');
    expect(DB::table('imgverse_searches')->pluck('hash')->all())->toBe(['new']);
});

it('runs it every hour', function (): void {
    expect($this->plugin->runSchedules())->toBe(1)->and($this->plugin->runSchedules())->toBe(0)->and($this->plugin->runSchedules(now()->addMinutes(61)))->toBe(1);
});
