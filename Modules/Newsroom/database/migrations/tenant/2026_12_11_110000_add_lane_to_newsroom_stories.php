<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Which lane a planned story went through: null = the day's plan, "fast" = the fast lane for
| rising stories (phase 17 step 2).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('newsroom_stories', function (Blueprint $table) {
            $table->string('lane', 10)->nullable()->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('newsroom_stories', function (Blueprint $table) {
            $table->dropColumn('lane');
        });
    }
};
