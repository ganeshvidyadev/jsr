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
        Schema::table('operators', function (Blueprint $table): void {
            $table->json('cancellation_slabs')->nullable()->after('cancellation_policy');
            $table->unsignedSmallInteger('quotation_validity_days')->nullable()->after('payment_terms');
            $table->decimal('default_minimum_hours', 8, 2)->nullable()->after('quotation_validity_days');
            $table->decimal('default_crew_halt_charge', 14, 2)->nullable()->after('default_minimum_hours');
            $table->decimal('default_night_halt_charge', 14, 2)->nullable()->after('default_crew_halt_charge');
            $table->decimal('default_baggage_allowance_kg', 8, 2)->nullable()->after('default_night_halt_charge');
        });

        Schema::table('aircraft', function (Blueprint $table): void {
            $table->decimal('fuel_surcharge_per_hour', 14, 2)->nullable()->after('hourly_price');
            $table->decimal('crew_halt_charge', 14, 2)->nullable()->after('minimum_hours');
            $table->decimal('night_halt_charge', 14, 2)->nullable()->after('crew_halt_charge');
            $table->text('pricing_notes')->nullable()->after('night_halt_charge');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('operators', function (Blueprint $table): void {
            $table->dropColumn([
                'cancellation_slabs',
                'quotation_validity_days',
                'default_minimum_hours',
                'default_crew_halt_charge',
                'default_night_halt_charge',
                'default_baggage_allowance_kg',
            ]);
        });

        Schema::table('aircraft', function (Blueprint $table): void {
            $table->dropColumn([
                'fuel_surcharge_per_hour',
                'crew_halt_charge',
                'night_halt_charge',
                'pricing_notes',
            ]);
        });
    }
};
