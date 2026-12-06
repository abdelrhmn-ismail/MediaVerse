<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seo_meta', function (Blueprint $table) {
            // On-page SEO score (0–100) and the failing checks, computed by SeoAnalyzer on save.
            $table->unsignedTinyInteger('seo_score')->nullable()->index()->after('sitemap_changefreq');
            $table->json('seo_issues')->nullable()->after('seo_score');
        });
    }

    public function down(): void
    {
        Schema::table('seo_meta', function (Blueprint $table) {
            $table->dropColumn(['seo_score', 'seo_issues']);
        });
    }
};
