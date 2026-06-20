<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portfolios', function (Blueprint $table): void {
            $table->string('broker_timezone_mode')->default('fixed_offset')->after('broker_timezone');
            $table->integer('broker_timezone_offset')->default(0)->after('broker_timezone_mode');
            $table->string('broker_timezone_label')->nullable()->after('broker_timezone_offset');
            $table->json('broker_timezone_config')->nullable()->after('broker_timezone_label');
        });
    }

    public function down(): void
    {
        Schema::table('portfolios', function (Blueprint $table): void {
            $table->dropColumn([
                'broker_timezone_mode',
                'broker_timezone_offset',
                'broker_timezone_label',
                'broker_timezone_config',
            ]);
        });
    }
};
