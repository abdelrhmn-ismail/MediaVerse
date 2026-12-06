<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Site database: SEO data of any content item (article, category, tag, author, page).
 * Empty values fall back to the item's own fields and then to the site's SEO defaults.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_meta', function (Blueprint $table) {
            $table->id();
            $table->morphs('seoable');

            // Search result
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->string('focus_keyword')->nullable();
            $table->json('secondary_keywords')->nullable();
            $table->string('canonical_url')->nullable();
            $table->string('breadcrumb_title')->nullable();

            // Robots (null = site default)
            $table->boolean('robots_index')->nullable();
            $table->boolean('robots_follow')->nullable();
            $table->boolean('robots_noarchive')->default(false);
            $table->boolean('robots_nosnippet')->default(false);
            $table->boolean('robots_noimageindex')->default(false);
            $table->integer('robots_max_snippet')->nullable();
            $table->string('robots_max_image_preview')->nullable();

            // Social
            $table->string('og_title')->nullable();
            $table->string('og_description', 320)->nullable();
            $table->string('og_image')->nullable();
            $table->string('og_type')->nullable();
            $table->string('twitter_card')->nullable();
            $table->string('twitter_title')->nullable();
            $table->string('twitter_description', 320)->nullable();
            $table->string('twitter_image')->nullable();

            // Structured data
            $table->string('schema_type')->nullable();
            $table->json('schema_custom')->nullable();

            // Sitemaps / Google News
            $table->json('news_keywords')->nullable();
            $table->boolean('sitemap_exclude')->default(false);
            $table->decimal('sitemap_priority', 2, 1)->nullable();
            $table->string('sitemap_changefreq')->nullable();

            $table->timestamps();

            $table->unique(['seoable_type', 'seoable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_meta');
    }
};
