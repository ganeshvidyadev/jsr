<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('flight_charges')
            ->where('code', 'brokerage')
            ->where('label', 'Brokerage / service fee')
            ->update(['label' => 'Service Fee']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('flight_charges')
            ->where('code', 'brokerage')
            ->where('label', 'Service Fee')
            ->update(['label' => 'Brokerage / service fee']);
    }
};
