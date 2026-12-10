<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Refreshes of old live articles (phase 19 step 1): why the article was picked, the new text the
     * AI wrote from fresh sources, what it changed, what the check found, and what happened to it.
     */
    public function up(): void
    {
        Schema::create('newsroom_refreshes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->index();
            $table->string('status', 20)->index();               // RefreshStatus
            $table->json('reasons');                             // list of {kind, detail}
            $table->string('title', 255)->nullable();
            $table->string('excerpt', 500)->nullable();
            $table->longText('body')->nullable();                // the new text, without the sources list
            $table->string('meta_title', 255)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->string('focus_keyword', 120)->nullable();     // only for articles that had none
            $table->string('summary', 500)->nullable();          // the "Updated" line
            $table->json('changes')->nullable();                 // what changed, for the editor
            $table->json('sources')->nullable();
            $table->json('problems')->nullable();                // what the check found
            $table->text('error')->nullable();
            $table->unsignedInteger('tokens')->default(0);
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsroom_refreshes');
    }
};
