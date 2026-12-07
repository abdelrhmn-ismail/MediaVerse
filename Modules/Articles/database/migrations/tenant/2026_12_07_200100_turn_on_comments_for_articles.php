<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Site database: the article's "Comments" switch (allow_comments) is on by default now that
 * the Comments module exists. Articles written before had it off only because there were no
 * comments yet, so they are turned on too (the site-wide setting still decides).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->boolean('allow_comments')->default(true)->change();
        });

        DB::table('articles')->update(['allow_comments' => true]);
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->boolean('allow_comments')->default(false)->change();
        });
    }
};
