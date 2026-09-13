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
        Schema::create('aircraft_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::table('aircraft_types', function (Blueprint $table): void {
            $table->foreignId('aircraft_category_id')->nullable()->after('id')->constrained('aircraft_categories')->nullOnDelete();
            $table->index(['aircraft_category_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aircraft_types', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('aircraft_category_id');
        });
        Schema::dropIfExists('aircraft_categories');
    }
};
