<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Site database: the media library. One row per file the site has on the media disk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('path')->unique(); // {site}/{folder}/{file} (older files: sites/{site}/{folder}/{file})
            $table->string('disk', 50);
            $table->string('mime', 100);
            $table->unsignedBigInteger('size')->default(0); // bytes
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('title')->nullable();
            $table->string('alt')->nullable();
            $table->string('caption')->nullable();
            $table->string('credit')->nullable();
            $table->string('folder')->nullable()->index(); // e.g. articles/2026/12
            // Central admin user id (no foreign key: different database).
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
