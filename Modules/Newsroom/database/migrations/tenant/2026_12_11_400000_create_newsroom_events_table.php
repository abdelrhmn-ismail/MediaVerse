<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The site's event calendar (Fed meetings, CPI days, earnings, game launches...): the newsroom
     * writes a preview a day or two before and a news piece on the day. Stories keep the event they
     * were written for, and data articles (market close, crypto daily) live in their own lane.
     */
    public function up(): void
    {
        Schema::create('newsroom_events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('kind', 20)->index();                 // EventKind
            $table->timestamp('starts_at')->index();
            $table->text('details')->nullable();                 // what it is, what to watch (for the writer)
            $table->json('keywords')->nullable();
            $table->boolean('write_preview')->default(true);
            $table->boolean('write_result')->default(true);
            $table->string('source', 20)->default('manual');     // manual, fred, finnhub
            $table->string('external_id', 100)->nullable()->unique();
            $table->foreignId('preview_story_id')->nullable();
            $table->foreignId('result_story_id')->nullable();
            $table->timestamps();
        });

        Schema::table('newsroom_stories', function (Blueprint $table) {
            $table->foreignId('event_id')->nullable()->index()->after('lane');
        });
    }

    public function down(): void
    {
        Schema::table('newsroom_stories', function (Blueprint $table) {
            $table->dropIndex(['event_id']);
            $table->dropColumn('event_id');
        });

        Schema::dropIfExists('newsroom_events');
    }
};
