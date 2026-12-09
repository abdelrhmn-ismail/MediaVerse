<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * article_links: which article links to which (read from the article text on save), for the
     * orphan report and so the same link is never added twice.
     * topics: hub pages (/topic/{slug}) for what the site covers most: an intro, a live price when
     * there is a ticker, and the latest articles that match the topic's terms.
     */
    public function up(): void
    {
        Schema::create('article_links', function (Blueprint $table) {
            $table->foreignId('from_article_id');
            $table->foreignId('to_article_id')->index();
            $table->primary(['from_article_id', 'to_article_id']);
        });

        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 100)->unique();
            $table->json('terms')->nullable();               // words that match articles (title, tags)
            $table->text('intro')->nullable();               // short evergreen HTML
            $table->string('market_symbol', 40)->nullable(); // Markets instrument shown with a live price
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topics');
        Schema::dropIfExists('article_links');
    }
};
