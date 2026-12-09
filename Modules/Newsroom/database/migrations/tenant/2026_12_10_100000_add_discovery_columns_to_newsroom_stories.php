<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('newsroom_stories', function (Blueprint $table) {
            // Every item found about the story: [{title, url, site, time, kind}] (kind: rss, trends).
            $table->json('signals')->nullable()->after('score');
            // Independent outlets that covered it, Google Trends search volume, fit with the niche (0-10, by AI).
            $table->unsignedSmallInteger('source_count')->default(0)->after('signals');
            $table->unsignedInteger('search_volume')->default(0)->after('source_count');
            $table->unsignedTinyInteger('niche_fit')->nullable()->after('search_volume');
            $table->timestamp('last_seen_at')->nullable()->index()->after('found_at');
        });
    }

    public function down(): void
    {
        Schema::table('newsroom_stories', function (Blueprint $table) {
            $table->dropColumn(['signals', 'source_count', 'search_volume', 'niche_fit', 'last_seen_at']);
        });
    }
};
