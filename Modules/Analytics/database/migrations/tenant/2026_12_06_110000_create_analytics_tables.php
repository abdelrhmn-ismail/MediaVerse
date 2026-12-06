<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Site database: visitor analytics. No raw IP addresses are stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        // One row per anonymous visitor (first-party cookie, or a daily hash when cookies are not available).
        Schema::create('analytics_visitors', function (Blueprint $table) {
            $table->id();
            $table->char('visitor_hash', 64)->unique();
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at')->index();
            $table->unsignedInteger('visits_count')->default(0);
            $table->unsignedInteger('page_views_count')->default(0);
            $table->string('first_source_type', 20)->nullable();
            $table->string('first_referrer_host')->nullable();
            $table->char('country_code', 2)->nullable();
            $table->timestamps();
        });

        // One row per visit (session): everything about where the visitor came from and with what.
        Schema::create('analytics_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitor_id')->constrained('analytics_visitors')->cascadeOnDelete();
            $table->timestamp('started_at')->index();
            $table->timestamp('last_activity_at')->index();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedInteger('engaged_seconds')->default(0);
            $table->unsignedSmallInteger('page_views_count')->default(0);
            $table->boolean('is_bounce')->default(true);
            $table->boolean('is_new_visitor')->default(false);
            $table->string('landing_path', 500)->nullable();
            $table->string('exit_path', 500)->nullable();

            // Traffic source
            $table->string('source_type', 20)->index(); // direct, search, social, referral, email, campaign
            $table->string('referrer_host')->nullable()->index();
            $table->text('referrer_url')->nullable();
            $table->string('search_engine', 60)->nullable();
            $table->string('search_keyword')->nullable();
            $table->string('social_network', 60)->nullable();
            $table->string('utm_source')->nullable();
            $table->string('utm_medium')->nullable();
            $table->string('utm_campaign')->nullable()->index();
            $table->string('utm_term')->nullable();
            $table->string('utm_content')->nullable();
            $table->string('click_id_network', 40)->nullable();

            // Device
            $table->string('device_type', 30)->nullable()->index();
            $table->string('device_brand', 60)->nullable();
            $table->string('device_model', 100)->nullable();
            $table->string('os_name', 60)->nullable();
            $table->string('os_version', 30)->nullable();
            $table->string('browser_name', 60)->nullable();
            $table->string('browser_version', 30)->nullable();
            $table->string('browser_engine', 30)->nullable();
            $table->unsignedSmallInteger('screen_width')->nullable();
            $table->unsignedSmallInteger('screen_height')->nullable();
            $table->string('language', 10)->nullable();

            // Location (from the IP, which is then discarded)
            $table->char('country_code', 2)->nullable()->index();
            $table->string('country_name', 80)->nullable();
            $table->string('region', 120)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('timezone', 60)->nullable();

            $table->timestamps();

            $table->index(['visitor_id', 'last_activity_at']);
        });

        // One row per page view.
        Schema::create('analytics_page_views', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique(); // lets the browser beacon update this row
            $table->foreignId('visit_id')->constrained('analytics_visits')->cascadeOnDelete();
            $table->foreignId('visitor_id')->constrained('analytics_visitors')->cascadeOnDelete();
            $table->string('path', 500);
            $table->string('page_type', 30)->nullable()->index(); // home, article, category, tag, author, page, search
            $table->nullableMorphs('viewable');
            $table->string('title')->nullable();
            $table->timestamp('viewed_at')->index();
            $table->unsignedInteger('engaged_seconds')->default(0);
            $table->unsignedTinyInteger('scroll_depth')->default(0); // percent
            $table->timestamps();
        });

        // Bot and crawler hits, kept apart so they never count as visits.
        Schema::create('analytics_bot_hits', function (Blueprint $table) {
            $table->id();
            $table->string('bot_name', 100)->nullable();
            $table->string('bot_category', 60)->nullable();
            $table->string('path', 500);
            $table->timestamp('hit_at')->index();
        });

        // Pre-computed daily numbers, one row per day + dimension + value.
        // dimension examples: total, source_type, referrer_host, country, device_type, browser, os, page, article
        Schema::create('analytics_daily_stats', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('dimension', 30);
            $table->string('value', 500)->default('');
            $table->string('label')->nullable();
            $table->unsignedInteger('page_views')->default(0);
            $table->unsignedInteger('visits')->default(0);
            $table->unsignedInteger('visitors')->default(0);
            $table->unsignedInteger('new_visitors')->default(0);
            $table->unsignedInteger('bounces')->default(0);
            $table->unsignedBigInteger('engaged_seconds')->default(0);
            $table->unsignedBigInteger('duration_seconds')->default(0);
            $table->timestamps();

            $table->index(['dimension', 'date']);
            $table->unique(['date', 'dimension', 'value'], 'analytics_daily_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_daily_stats');
        Schema::dropIfExists('analytics_bot_hits');
        Schema::dropIfExists('analytics_page_views');
        Schema::dropIfExists('analytics_visits');
        Schema::dropIfExists('analytics_visitors');
    }
};
