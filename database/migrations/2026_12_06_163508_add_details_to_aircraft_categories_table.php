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
        Schema::table('aircraft_categories', function (Blueprint $table): void {
            $table->string('passenger_capacity', 50)->nullable()->after('slug');
            $table->string('typical_range', 120)->nullable()->after('passenger_capacity');
            $table->text('best_use')->nullable()->after('typical_range');
            $table->text('popular_models')->nullable()->after('best_use');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aircraft_categories', function (Blueprint $table): void {
            $table->dropColumn(['passenger_capacity', 'typical_range', 'best_use', 'popular_models']);
        });
    }
};
