<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Smart alerts (phase 19 step 6): unusual numbers of the site, with the likely reason the AI
     * read in the numbers around them.
     */
    public function up(): void
    {
        Schema::create('newsroom_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 30)->index();                 // AlertKind
            $table->string('subject', 255)->default('');         // what it is about (article id, host); '' for the site
            $table->string('title', 500);                        // English, with the numbers
            $table->json('facts')->nullable();                   // the numbers around it, given to the AI
            $table->text('reason')->nullable();                  // the AI's likely reason (English)
            $table->string('url', 500)->nullable();              // the page it is about, if any
            $table->string('model', 150)->nullable();
            $table->timestamp('sent_at')->nullable();            // sent on Telegram
            $table->timestamp('seen_at')->nullable();            // closed on the dashboard
            $table->timestamps();
            $table->index(['kind', 'subject', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsroom_alerts');
    }
};
