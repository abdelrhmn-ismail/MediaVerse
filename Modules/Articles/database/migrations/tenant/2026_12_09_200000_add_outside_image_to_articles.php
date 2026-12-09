<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| An outside featured image, shown straight from where it lives (the newsroom's Unsplash photos are
| hot-linked, as Unsplash asks) when no image was uploaded, and the link of the photo's credit
| (the photographer's page).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('featured_image_url', 1000)->nullable()->after('featured_image');
            $table->string('featured_image_credit_url', 1000)->nullable()->after('featured_image_credit');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['featured_image_url', 'featured_image_credit_url']);
        });
    }
};
