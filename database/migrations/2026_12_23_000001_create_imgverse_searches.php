<?php

/**
 * The plugin's one table: each service's answer to a search, kept for a day.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imgverse_searches', function (Blueprint $table): void {
            $table->string('hash', 64)->primary();
            $table->jsonb('photos');
            $table->boolean('more');
            $table->timestampTz('expires_at')->index();
        });
    }
};
