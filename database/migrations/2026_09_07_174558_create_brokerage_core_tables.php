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
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->unsignedSmallInteger('year');
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['type', 'year']);
        });
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('customer_number')->nullable()->unique();
            $table->string('customer_type', 30);
            $table->string('title', 20)->nullable();
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('company')->nullable();
            $table->string('email')->nullable()->index();
            $table->string('phone', 30)->index();
            $table->string('whatsapp', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->default('India');
            $table->string('gst_number', 30)->nullable();
            $table->string('lead_source')->nullable();
            $table->foreignId('assigned_sales_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->nullable()->unique();
            $table->string('city')->index();
            $table->string('state')->nullable()->index();
            $table->string('country')->default('India');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('location_type', 40)->index();
            $table->boolean('landing_permission_required')->default(false);
            $table->string('operating_hours')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('charter_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number')->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('trip_type', 30);
            $table->string('status', 40)->index();
            $table->string('purpose', 40);
            $table->unsignedSmallInteger('adults')->default(1);
            $table->unsignedSmallInteger('children')->default(0);
            $table->unsignedSmallInteger('infants')->default(0);
            $table->unsignedSmallInteger('total_passengers');
            $table->string('approximate_baggage')->nullable();
            $table->string('preferred_helicopter_type')->nullable();
            $table->unsignedBigInteger('budget_amount')->nullable();
            $table->char('currency', 3)->default('INR');
            $table->boolean('hotel_required')->default(false);
            $table->boolean('luxury_car_required')->default(false);
            $table->boolean('ground_transportation_required')->default(false);
            $table->text('special_assistance')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'submitted_at']);
            $table->index(['assigned_user_id', 'status']);
        });
        Schema::create('charter_request_segments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('charter_request_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->foreignId('origin_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('destination_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('origin_text');
            $table->string('destination_text');
            $table->date('departure_date');
            $table->time('preferred_departure_time')->nullable();
            $table->timestamps();
            $table->unique(['charter_request_id', 'sequence']);
            $table->index(['departure_date', 'origin_location_id', 'destination_location_id'], 'charter_segments_route_date_index');
        });
        Schema::create('status_histories', function (Blueprint $table) {
            $table->id();
            $table->morphs('statusable');
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('status_histories');
        Schema::dropIfExists('charter_request_segments');
        Schema::dropIfExists('charter_requests');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('document_sequences');
    }
};
