<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Central database: daily totals per site, for the "All sites" dashboard.
 * Filled by analytics:rollup from each site's own analytics tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_daily_stats', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->date('date');
            $table->unsignedInteger('page_views')->default(0);
            $table->unsignedInteger('visits')->default(0);
            $table->unsignedInteger('visitors')->default(0);
            $table->unsignedInteger('new_visitors')->default(0);
            $table->unsignedInteger('bounces')->default(0);
            $table->unsignedBigInteger('engaged_seconds')->default(0);
            $table->unsignedInteger('articles_published')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'date']);
            $table->index('date');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_daily_stats');
    }
};
