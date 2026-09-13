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
        Schema::create('charter_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::table('charter_requests', function (Blueprint $table): void {
            $table->foreignId('charter_type_id')->nullable()->after('customer_id')->constrained('charter_types')->nullOnDelete();
            $table->index(['charter_type_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('charter_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('charter_type_id');
        });
        Schema::dropIfExists('charter_types');
    }
};
