<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Auto-publish by confidence (phase 17 step 4): the confidence of each written article and why it
| waits for review, a fingerprint of the text as written (to see whether an editor changed it), and
| what happened in review: auto (published on its own), approved (no changes), edited, rejected.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('newsroom_stories', function (Blueprint $table) {
            $table->unsignedTinyInteger('confidence')->nullable()->after('score');
            $table->json('review_reasons')->nullable()->after('confidence');
            $table->string('written_hash', 40)->nullable()->after('review_reasons');
            $table->string('review_outcome', 12)->nullable()->after('written_hash');
            $table->timestamp('reviewed_at')->nullable()->after('review_outcome');
            $table->index(['category_id', 'type', 'reviewed_at']);
        });
    }

    public function down(): void
    {
        Schema::table('newsroom_stories', function (Blueprint $table) {
            $table->dropIndex(['category_id', 'type', 'reviewed_at']);
            $table->dropColumn(['confidence', 'review_reasons', 'written_hash', 'review_outcome', 'reviewed_at']);
        });
    }
};
