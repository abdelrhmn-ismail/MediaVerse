<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rules of the site (phase 19 step 4): "when this happens, do that", built from fixed parts,
     * and the log of each time a rule fired.
     */
    public function up(): void
    {
        Schema::create('newsroom_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->string('trigger', 30);                      // RuleTrigger
            $table->unsignedInteger('threshold')->default(0);   // views, comments, % or days, by trigger
            $table->foreignId('category_id')->nullable();       // "published in category X"
            $table->string('action', 30);                       // RuleAction
            $table->string('message', 500)->nullable();         // Telegram text
            $table->unsignedSmallInteger('cooldown_hours')->default(24);
            $table->timestamp('last_fired_at')->nullable();
            $table->unsignedInteger('fired_count')->default(0);
            $table->timestamps();
        });

        Schema::create('newsroom_rule_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rule_id')->index();
            $table->string('target_type', 20);                  // article, category
            $table->unsignedBigInteger('target_id');
            $table->string('target_name', 255)->nullable();
            $table->boolean('ok')->default(true);
            $table->string('result', 500);
            $table->timestamp('created_at')->index();
            $table->index(['rule_id', 'target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsroom_rule_runs');
        Schema::dropIfExists('newsroom_rules');
    }
};
