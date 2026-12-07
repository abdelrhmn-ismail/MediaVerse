<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Site database: the header and footer menus of this site. A link points to a category,
 * a page or any URL; header links can have one level of children (a dropdown).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('location', 20); // header / footer
            $table->foreignId('parent_id')->nullable()->constrained('menu_items')->cascadeOnDelete();
            $table->string('label')->nullable(); // empty = the category name or page title
            $table->string('type', 20); // category / page / url
            $table->unsignedBigInteger('target_id')->nullable(); // category or page id
            $table->string('url', 2048)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('open_in_new_tab')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['location', 'parent_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
