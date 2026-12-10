<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SEO fixes (phase 19 step 7): the AI fixes an article's SEO problems (meta title and
     * description, focus keyword, excerpt, image alt text) from the article itself; internal links
     * are added without the AI. Each fix is kept, applied or not.
     */
    public function up(): void
    {
        Schema::create('newsroom_seo_fixes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->index();
            $table->string('status', 20)->index();               // SeoFixStatus
            $table->json('problems');                            // kinds found (SeoFixService::KINDS)
            $table->json('changes')->nullable();                 // {field: {before, after}}; image alts as a list
            $table->json('skipped')->nullable();                 // English: problems with no usable fix
            $table->string('error', 1000)->nullable();
            $table->string('model', 150)->nullable();
            $table->unsignedInteger('tokens')->default(0);
            $table->foreignId('admin_user_id')->nullable();      // who asked for it (null: automatic)
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsroom_seo_fixes');
    }
};
