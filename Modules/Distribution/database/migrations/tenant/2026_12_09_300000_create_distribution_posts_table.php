<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Site database: what was posted where. One row per article and channel (Telegram, Bluesky,
 * Facebook, web push), so an article is never posted twice to the same channel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distribution_posts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('article_id');
            $table->string('channel', 20);
            $table->string('status', 20)->default('pending')->index();
            $table->string('external_id')->nullable();
            $table->string('external_url', 500)->nullable();
            $table->unsignedInteger('recipients')->nullable(); // web push: notifications delivered
            $table->text('error')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('posted_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['article_id', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distribution_posts');
    }
};
