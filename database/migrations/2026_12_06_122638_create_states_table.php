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
        Schema::create('states', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code', 10);
            $table->string('type', 30)->default('state');
            $table->string('country_code', 2)->default('IN');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['country_code', 'name']);
            $table->unique(['country_code', 'code']);
            $table->index(['country_code', 'is_active', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('states');
    }
};
