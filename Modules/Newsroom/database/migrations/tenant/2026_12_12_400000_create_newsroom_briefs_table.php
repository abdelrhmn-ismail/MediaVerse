<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Morning briefs (phase 19 step 5): each morning the numbers of the day before become a short
     * brief (what happened, what worked, what needs attention) with buttons that act on it.
     */
    public function up(): void
    {
        Schema::create('newsroom_briefs', function (Blueprint $table) {
            $table->id();
            $table->date('day')->unique();                       // the day the brief is about (yesterday)
            $table->json('facts');                               // the numbers given to the AI
            $table->string('headline', 500)->nullable();         // English, one sentence
            $table->json('happened')->nullable();                // list of short English lines
            $table->json('worked')->nullable();
            $table->json('attention')->nullable();
            $table->json('actions')->nullable();                 // [{kind, count?, query?, impressions?, done?}]
            $table->string('model', 150)->nullable();            // null: written without the AI
            $table->unsignedInteger('tokens')->default(0);
            $table->timestamp('sent_at')->nullable();            // sent on Telegram
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsroom_briefs');
    }
};
