<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Eval runs of the writer: one row per topic of a run, with its score out of 100 and the parts
     * (facts, sources, structure, length, SEO, originality), so prompt versions can be compared.
     */
    public function up(): void
    {
        Schema::create('newsroom_evals', function (Blueprint $table) {
            $table->id();
            $table->string('run', 40)->index();               // one run = one time the eval set was written
            $table->string('prompt_version', 30)->index();
            $table->string('topic', 250);
            $table->unsignedTinyInteger('score')->default(0);
            $table->json('parts')->nullable();
            $table->json('problems')->nullable();
            $table->unsignedInteger('words')->default(0);
            $table->unsignedInteger('tokens')->default(0);
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsroom_evals');
    }
};
