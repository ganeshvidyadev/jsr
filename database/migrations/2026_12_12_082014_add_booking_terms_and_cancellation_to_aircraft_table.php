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
        Schema::table('aircraft', function (Blueprint $table): void {
            $table->decimal('min_baggage_allowance_kg', 8, 2)->nullable()->after('maximum_baggage_kg');
            $table->text('booking_terms')->nullable()->after('pricing_notes');
            $table->text('cancellation_policy')->nullable()->after('booking_terms');
            $table->json('cancellation_slabs')->nullable()->after('cancellation_policy');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aircraft', function (Blueprint $table): void {
            $table->dropColumn([
                'min_baggage_allowance_kg',
                'booking_terms',
                'cancellation_policy',
                'cancellation_slabs',
            ]);
        });
    }
};
