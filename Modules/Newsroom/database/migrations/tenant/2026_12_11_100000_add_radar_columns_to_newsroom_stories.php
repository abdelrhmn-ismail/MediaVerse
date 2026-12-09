<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Trend radar (phase 17 step 1): how fast a story grows (outlets with an item in the last two
| hours), how much people look it up (Wikipedia views, the site's own searches), and when it
| started rising.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('newsroom_stories', function (Blueprint $table) {
            $table->unsignedTinyInteger('growth')->default(0)->after('search_volume');
            $table->unsignedInteger('interest')->default(0)->after('growth');
            $table->timestamp('rising_at')->nullable()->index()->after('last_seen_at');
        });
    }

    public function down(): void
    {
        Schema::table('newsroom_stories', function (Blueprint $table) {
            $table->dropColumn(['growth', 'interest', 'rising_at']);
        });
    }
};
