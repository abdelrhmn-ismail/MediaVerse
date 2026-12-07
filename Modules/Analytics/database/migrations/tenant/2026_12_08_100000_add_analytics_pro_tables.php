<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Site database, phase 14 (full visitor analysis):
 * - visits get a source name (AI assistant, Google News / Discover);
 * - daily stats get scroll depth and engaged time buckets;
 * - raw events (searches, newsletter sign-ups, comments, outbound and share clicks);
 * - daily roll-ups of goals and internal search terms.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('analytics_visits', function (Blueprint $table) {
            // "ChatGPT", "Perplexity", "Google News", "Google Discover", ... (source types ai / news)
            $table->string('source_name', 60)->nullable()->after('social_network');
        });

        Schema::table('analytics_daily_stats', function (Blueprint $table) {
            // Page rows (page, article, page_total, ...): page views that reached 25 / 50 / 75 / 100 % of the page.
            $table->unsignedInteger('scroll_25')->default(0)->after('duration_seconds');
            $table->unsignedInteger('scroll_50')->default(0)->after('scroll_25');
            $table->unsignedInteger('scroll_75')->default(0)->after('scroll_50');
            $table->unsignedInteger('scroll_100')->default(0)->after('scroll_75');

            // Engaged time buckets: visits on visit rows (total, source_type, country, ...),
            // page views on page rows (page, article, page_total, ...).
            $table->unsignedInteger('time_0_10')->default(0)->after('scroll_100');
            $table->unsignedInteger('time_10_30')->default(0)->after('time_0_10');
            $table->unsignedInteger('time_30_60')->default(0)->after('time_10_30');
            $table->unsignedInteger('time_60_180')->default(0)->after('time_30_60');
            $table->unsignedInteger('time_180_plus')->default(0)->after('time_60_180');
        });

        // Things visitors do besides viewing pages. Deleted with the raw data by analytics:prune.
        Schema::create('analytics_events', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30); // search, newsletter_signup, comment, outbound_click, share_click
            $table->unsignedBigInteger('visit_id')->nullable()->index();
            $table->unsignedBigInteger('visitor_id')->nullable();
            $table->unsignedBigInteger('page_view_id')->nullable();
            $table->string('source_type', 20)->nullable(); // copied from the visit, for the roll-up
            $table->string('path', 500)->nullable(); // page the event happened on
            $table->nullableMorphs('viewable'); // article the event happened on
            $table->string('target', 500)->nullable(); // search term, outbound URL, share network
            $table->integer('value')->nullable(); // search: number of results
            $table->timestamp('occurred_at')->index();

            $table->index(['name', 'occurred_at']);
        });

        // Goals per day. dimension: total (value ''), source_type, article (value = id), page (value = path).
        // events = how many times; visits = how many different visits reached the goal.
        Schema::create('analytics_daily_goals', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('goal', 30);
            $table->string('dimension', 30);
            $table->string('value', 500)->default('');
            $table->string('label')->nullable();
            $table->unsignedInteger('events')->default(0);
            $table->unsignedInteger('visits')->default(0);
            $table->timestamps();

            $table->index('date');
            $table->index(['dimension', 'date']);
        });

        // Internal search terms per day (lower case).
        Schema::create('analytics_daily_searches', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('term', 191);
            $table->unsignedInteger('searches')->default(0);
            $table->unsignedInteger('zero_result_searches')->default(0);
            $table->unsignedBigInteger('results')->default(0); // sum of result counts
            $table->unsignedInteger('visitors')->default(0);
            $table->timestamps();

            $table->unique(['date', 'term']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_daily_searches');
        Schema::dropIfExists('analytics_daily_goals');
        Schema::dropIfExists('analytics_events');

        Schema::table('analytics_daily_stats', function (Blueprint $table) {
            $table->dropColumn(['scroll_25', 'scroll_50', 'scroll_75', 'scroll_100', 'time_0_10', 'time_10_30', 'time_30_60', 'time_60_180', 'time_180_plus']);
        });

        Schema::table('analytics_visits', function (Blueprint $table) {
            $table->dropColumn('source_name');
        });
    }
};
