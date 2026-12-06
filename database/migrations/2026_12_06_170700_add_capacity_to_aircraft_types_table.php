<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Seat capacity and maximum flying range per helicopter type, used to
     * offer only the types that can carry the passengers and fly every leg.
     */
    public function up(): void
    {
        Schema::table('aircraft_types', function (Blueprint $table): void {
            $table->unsignedSmallInteger('seat_capacity')->nullable()->after('model');
            $table->unsignedInteger('max_range_km')->nullable()->after('seat_capacity');
        });
    }

    public function down(): void
    {
        Schema::table('aircraft_types', function (Blueprint $table): void {
            $table->dropColumn(['seat_capacity', 'max_range_km']);
        });
    }
};
