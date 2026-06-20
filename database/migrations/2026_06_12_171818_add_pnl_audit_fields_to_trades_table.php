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
        Schema::table('trades', function (Blueprint $table) {
            $table->decimal('gross_profit_loss', 15, 2)->nullable()->after('status');
            $table->decimal('calculated_profit_loss', 15, 2)->nullable()->after('gross_profit_loss');
            // profit_loss, swap, and commission already exist
            $table->string('pnl_calculation_method', 20)->nullable()->after('commission');
            $table->boolean('pnl_overridden')->default(false)->after('pnl_calculation_method');
            $table->decimal('profit_loss_override', 15, 2)->nullable()->after('pnl_overridden');
            $table->string('pnl_override_reason', 255)->nullable()->after('profit_loss_override');
            $table->foreignId('symbol_spec_id')->nullable()->after('pnl_override_reason')->constrained('symbol_specs')->nullOnDelete();
            $table->string('pnl_warning', 500)->nullable()->after('symbol_spec_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trades', function (Blueprint $table) {
            $table->dropForeign(['symbol_spec_id']);
            $table->dropColumn([
                'gross_profit_loss',
                'calculated_profit_loss',
                'pnl_calculation_method',
                'pnl_overridden',
                'profit_loss_override',
                'pnl_override_reason',
                'symbol_spec_id',
                'pnl_warning',
            ]);
        });
    }
};
