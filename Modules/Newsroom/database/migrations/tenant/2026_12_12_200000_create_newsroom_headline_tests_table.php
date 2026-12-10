<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Headline tests (phase 19 step 3): two headlines of one article take turns, a day each, and
     * the one readers click more often from the home and category pages is kept.
     */
    public function up(): void
    {
        Schema::create('newsroom_headline_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->index();
            $table->string('status', 20)->index();               // HeadlineTestStatus
            $table->string('title_a', 255);                      // the headline it had
            $table->string('title_b', 255);                      // the challenger
            $table->char('showing', 1)->default('a');            // a or b
            $table->timestamp('switched_at');                    // when the current one went up
            $table->timestamp('ends_at');
            $table->json('periods')->nullable();                 // [{variant, from, to, list_views, clicks}]
            $table->char('winner', 1)->nullable();
            $table->string('result', 500)->nullable();           // English, shown to editors and given to the writer
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsroom_headline_tests');
    }
};
