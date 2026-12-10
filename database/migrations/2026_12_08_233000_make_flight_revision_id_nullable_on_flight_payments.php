<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flight_payments', function (Blueprint $table): void {
            $table->unsignedBigInteger('flight_revision_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('flight_payments', function (Blueprint $table): void {
            $table->unsignedBigInteger('flight_revision_id')->nullable(false)->change();
        });
    }
};
