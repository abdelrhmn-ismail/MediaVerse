<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Every correction made to an article, listed on the site's /corrections page. */
    public function up(): void
    {
        Schema::create('article_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->index();
            $table->text('text');
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_corrections');
    }
};
