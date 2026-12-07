<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Site database: IndexNow pings sent for this site and how the search engines answered.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indexnow_submissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('url_count');
            $table->string('first_url', 500)->nullable();
            $table->unsignedSmallInteger('status_code')->nullable(); // null when the request failed
            $table->string('error', 500)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indexnow_submissions');
    }
};
