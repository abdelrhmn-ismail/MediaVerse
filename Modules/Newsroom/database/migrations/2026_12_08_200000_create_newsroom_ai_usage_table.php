<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * AI use per provider and model per day, with rest periods (cool-downs).
     * Central: the free limits belong to the provider account, shared by every site.
     */
    public function up(): void
    {
        Schema::create('newsroom_ai_usage', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('provider', 30);
            $table->string('model', 120);
            $table->unsignedInteger('requests')->default(0);
            $table->unsignedBigInteger('tokens')->default(0);
            $table->unsignedInteger('failures')->default(0);
            $table->timestamp('cooldown_until')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamps();

            $table->unique(['date', 'provider', 'model']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsroom_ai_usage');
    }
};
