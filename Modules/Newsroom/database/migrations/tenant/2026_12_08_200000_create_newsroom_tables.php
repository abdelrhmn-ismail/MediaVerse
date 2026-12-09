<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Where the newsroom looks for the day's stories: Google Trends RSS, outlets' RSS feeds, GDELT.
        Schema::create('newsroom_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('type', 20);                       // SourceType
            $table->string('url', 1000);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_fetched_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamps();
        });

        // A story found by discovery, then planned, researched and written into an article.
        Schema::create('newsroom_stories', function (Blueprint $table) {
            $table->id();
            $table->string('fingerprint', 64)->unique();      // hash of the normalised title: no story twice
            $table->string('title', 500);
            $table->text('summary')->nullable();
            $table->string('url', 1000)->nullable();          // the item's own link
            $table->string('source_name', 120)->nullable();
            $table->foreignId('source_id')->nullable()->index();
            $table->timestamp('found_at')->nullable();
            $table->timestamp('source_published_at')->nullable();
            $table->unsignedSmallInteger('score')->default(0);

            $table->string('status', 20)->default('new')->index();   // StoryStatus
            $table->string('type', 20)->nullable();                   // ArticleType
            $table->text('angle')->nullable();
            $table->foreignId('category_id')->nullable();
            $table->json('keywords')->nullable();
            $table->date('plan_date')->nullable()->index();
            $table->timestamp('publish_at')->nullable();

            $table->json('notes')->nullable();                // research notes: facts, numbers, quotes
            $table->json('sources')->nullable();              // [{title, url}] cited in the article
            $table->foreignId('article_id')->nullable()->index();
            $table->text('error')->nullable();                // why it failed or was held
            $table->timestamps();
        });

        // Every AI call: which stage, which provider and model, tokens, result.
        Schema::create('newsroom_runs', function (Blueprint $table) {
            $table->id();
            $table->string('stage', 30)->index();             // plan, research, write, check, ...
            $table->string('provider', 30)->nullable();
            $table->string('model', 120)->nullable();
            $table->foreignId('story_id')->nullable()->index();
            $table->foreignId('article_id')->nullable()->index();
            $table->string('status', 20);                     // ok, failed
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsroom_runs');
        Schema::dropIfExists('newsroom_stories');
        Schema::dropIfExists('newsroom_sources');
    }
};
