<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Fill missing type seat capacity and range from the largest aircraft of that type.
     */
    public function up(): void
    {
        $fleet = DB::table('aircraft')
            ->whereNull('deleted_at')
            ->groupBy('aircraft_type_id')
            ->selectRaw('aircraft_type_id, MAX(passenger_capacity) as seats, MAX(range_km) as range_km')
            ->get();

        foreach ($fleet as $type) {
            DB::table('aircraft_types')->where('id', $type->aircraft_type_id)->whereNull('seat_capacity')->update(['seat_capacity' => $type->seats]);
            DB::table('aircraft_types')->where('id', $type->aircraft_type_id)->whereNull('max_range_km')->update(['max_range_km' => $type->range_km]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
