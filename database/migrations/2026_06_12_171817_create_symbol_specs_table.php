<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('symbol_specs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->nullable()->constrained()->nullOnDelete();
            
            // Uniqueness handling
            // This treats NULL portfolio_id as 0, avoiding MySQL's behavior where NULLs are distinct
            // Handled via Model hooks since MySQL has issues with generated columns referencing foreign keys
            $table->unsignedBigInteger('portfolio_scope')->default(0);
            
            $table->string('symbol_original', 50);
            $table->string('symbol_key', 50)->index();
            $table->string('canonical_symbol', 50)->index();
            
            $table->decimal('contract_size', 20, 8);
            $table->decimal('tick_size', 20, 8);
            $table->decimal('tick_value', 20, 8);
            $table->decimal('point', 20, 8)->nullable();
            $table->integer('digits')->nullable();
            
            $table->string('profit_currency', 10)->nullable();
            $table->string('base_currency', 10)->nullable();
            $table->string('quote_currency', 10)->nullable();
            
            $table->enum('source', ['manual', 'mt5', 'default'])->default('manual');
            $table->timestamp('last_synced_at')->nullable();
            
            $table->timestamps();

            // The main unique index using the generated scope column
            $table->unique(['portfolio_scope', 'symbol_key'], 'sym_specs_portfolio_symbol_unique');
            
            // Helpful index for canonical lookup
            $table->index(['portfolio_scope', 'canonical_symbol'], 'sym_specs_portfolio_canonical_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('symbol_specs');
    }
};
