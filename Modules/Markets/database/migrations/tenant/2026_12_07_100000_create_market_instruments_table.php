<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The instruments a site shows (indices, currencies, crypto, ...) with their latest quote.
     */
    public function up(): void
    {
        Schema::create('market_instruments', function (Blueprint $table) {
            $table->id();
            $table->string('symbol', 40)->unique();          // provider symbol: SPX, EUR/USD, BTC/USD
            $table->string('name', 80);                       // shown on the site: "S&P 500"
            $table->string('group', 20)->index();             // MarketGroup
            $table->unsignedTinyInteger('decimals')->default(2);
            $table->unsignedInteger('position')->default(0)->index();
            $table->boolean('show_in_ticker')->default(true);
            $table->boolean('is_active')->default(true);

            // Latest quote, written by markets:refresh.
            $table->decimal('price', 20, 6)->nullable();
            $table->decimal('previous_close', 20, 6)->nullable();
            $table->decimal('change', 20, 6)->nullable();
            $table->decimal('change_percent', 10, 4)->nullable();
            $table->string('currency', 10)->nullable();
            $table->boolean('market_open')->nullable();
            $table->timestamp('quoted_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('market_instruments');
    }
};
