<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Google Search Console data of the site (phase 17 step 3), copied once a day by
| seo:search-console: clicks per page and day, the search queries of each page over the last
| 28 days, and the index status of recent articles (URL Inspection).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_console_pages', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('path', 500);
            $table->unsignedInteger('clicks')->default(0);
            $table->unsignedInteger('impressions')->default(0);
            $table->decimal('position', 6, 2)->default(0);

            $table->unique(['date', 'path']);
            $table->index('path');
        });

        Schema::create('search_console_queries', function (Blueprint $table) {
            $table->id();
            $table->string('path', 500)->index();
            $table->string('query', 300);
            $table->unsignedInteger('clicks')->default(0);
            $table->unsignedInteger('impressions')->default(0);
            $table->decimal('position', 6, 2)->default(0);
        });

        Schema::create('search_console_inspections', function (Blueprint $table) {
            $table->id();
            $table->string('path', 500)->unique();
            $table->foreignId('article_id')->nullable()->index();
            $table->string('verdict', 20);                 // PASS, NEUTRAL, FAIL, ...
            $table->string('coverage', 200)->nullable();   // "Submitted and indexed", "Crawled - currently not indexed", ...
            $table->timestamp('last_crawl_at')->nullable();
            $table->timestamp('checked_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_console_inspections');
        Schema::dropIfExists('search_console_queries');
        Schema::dropIfExists('search_console_pages');
    }
};
