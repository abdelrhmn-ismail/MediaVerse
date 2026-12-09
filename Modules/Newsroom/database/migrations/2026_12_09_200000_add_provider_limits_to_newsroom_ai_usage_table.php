<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Central: what the provider itself says is left (rate-limit headers of its last answer),
 * next to MediaVerse's own count.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('newsroom_ai_usage', function (Blueprint $table) {
            $table->json('provider_limits')->nullable()->after('tokens');
            $table->timestamp('limits_checked_at')->nullable()->after('provider_limits');
        });
    }

    public function down(): void
    {
        Schema::table('newsroom_ai_usage', function (Blueprint $table) {
            $table->dropColumn(['provider_limits', 'limits_checked_at']);
        });
    }
};
