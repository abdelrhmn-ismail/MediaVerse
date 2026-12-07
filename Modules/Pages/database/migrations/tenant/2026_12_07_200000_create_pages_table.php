<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Site database: static pages of this site (About, Contact, Privacy, ...), shown at "/{slug}".
 * SEO data lives in seo_meta (Seo module), like every other content item.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug', 120)->unique();
            $table->longText('body')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->string('template', 20)->default('default');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
