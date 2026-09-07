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
        Schema::create('operators', function (Blueprint $table) {
            $table->id();
            $table->string('operator_number')->unique();
            $table->string('company_name');
            $table->string('legal_name')->nullable();
            $table->string('contact_person');
            $table->string('phone', 30);
            $table->string('whatsapp', 30)->nullable();
            $table->string('email')->index();
            $table->string('website')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->default('India');
            $table->string('gst_number', 30)->nullable();
            $table->text('aviation_approval_details')->nullable();
            $table->text('insurance_information')->nullable();
            $table->string('base_location')->nullable();
            $table->json('operating_regions')->nullable();
            $table->string('emergency_contact')->nullable();
            $table->text('payment_terms')->nullable();
            $table->text('cancellation_policy')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->index();
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('aircraft_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('manufacturer')->nullable();
            $table->string('model')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('aircraft', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained()->restrictOnDelete();
            $table->foreignId('aircraft_type_id')->constrained()->restrictOnDelete();
            $table->string('registration_number')->unique();
            $table->unsignedSmallInteger('passenger_capacity');
            $table->unsignedSmallInteger('crew_capacity')->default(1);
            $table->string('base_location')->nullable();
            $table->unsignedInteger('range_km')->nullable();
            $table->unsignedInteger('cruise_speed_kmh')->nullable();
            $table->string('baggage_capacity')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->text('description')->nullable();
            $table->string('status', 30)->index();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['operator_id', 'status', 'passenger_capacity']);
        });
        Schema::create('aircraft_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->char('currency', 3)->default('INR');
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('aircraft_rate_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_rate_id')->constrained()->cascadeOnDelete();
            $table->string('component_type', 50);
            $table->string('calculation_method', 30);
            $table->unsignedBigInteger('amount');
            $table->decimal('quantity', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('aircraft_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('status', 30);
            $table->string('location')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['aircraft_id', 'date', 'status']);
        });
        Schema::create('operator_quote_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number')->unique();
            $table->foreignId('charter_request_id')->constrained()->restrictOnDelete();
            $table->foreignId('operator_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 30)->index();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['charter_request_id', 'operator_id', 'request_number'], 'operator_quote_request_unique');
        });
        Schema::create('operator_quotes', function (Blueprint $table) {
            $table->id();
            $table->string('quote_reference')->unique();
            $table->foreignId('operator_quote_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('charter_request_id')->constrained()->restrictOnDelete();
            $table->foreignId('operator_id')->constrained()->restrictOnDelete();
            $table->foreignId('aircraft_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('total_operator_cost');
            $table->char('currency', 3)->default('INR');
            $table->timestamp('valid_until')->nullable();
            $table->text('cancellation_terms')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['charter_request_id', 'operator_id']);
        });
        Schema::create('operator_quote_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_quote_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->string('component_type', 50);
            $table->unsignedBigInteger('amount');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('customer_quotes', function (Blueprint $table) {
            $table->id();
            $table->string('quote_number')->unique();
            $table->foreignId('charter_request_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('revision_number')->default(1);
            $table->foreignId('supersedes_id')->nullable()->constrained('customer_quotes')->nullOnDelete();
            $table->string('status', 30)->index();
            $table->timestamp('valid_until');
            $table->text('inclusions')->nullable();
            $table->text('exclusions')->nullable();
            $table->text('payment_terms')->nullable();
            $table->text('cancellation_terms')->nullable();
            $table->text('customer_notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->string('acceptance_token', 64)->nullable()->unique();
            $table->timestamp('accepted_at')->nullable();
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['charter_request_id', 'revision_number']);
        });
        Schema::create('customer_quote_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_quote_id')->constrained()->cascadeOnDelete();
            $table->foreignId('operator_quote_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->unsignedBigInteger('operator_cost');
            $table->unsignedBigInteger('brokerage_amount');
            $table->unsignedBigInteger('service_fee')->default(0);
            $table->unsignedBigInteger('tax_amount')->default(0);
            $table->unsignedBigInteger('total_amount');
            $table->char('currency', 3)->default('INR');
            $table->boolean('is_selected')->default(false);
            $table->timestamps();
        });
        Schema::create('customer_quote_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_quote_option_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->string('component_type', 50);
            $table->unsignedBigInteger('amount');
            $table->boolean('is_customer_visible')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_number')->unique();
            $table->foreignId('charter_request_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_quote_option_id')->constrained()->restrictOnDelete();
            $table->foreignId('operator_id')->constrained()->restrictOnDelete();
            $table->foreignId('aircraft_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('total_amount');
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->unsignedBigInteger('outstanding_amount');
            $table->char('currency', 3)->default('INR');
            $table->string('status', 40)->index();
            $table->timestamp('operator_confirmed_at')->nullable();
            $table->foreignId('operator_confirmed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('operator_confirmation_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('booking_passengers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('full_name');
            $table->unsignedSmallInteger('age')->nullable();
            $table->string('gender', 30)->nullable();
            $table->string('passenger_category', 30);
            $table->decimal('approximate_weight_kg', 6, 2)->nullable();
            $table->string('baggage')->nullable();
            $table->string('nationality')->nullable();
            $table->text('special_requirements')->nullable();
            $table->timestamps();
        });
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_reference')->unique();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3)->default('INR');
            $table->string('method', 30);
            $table->string('status', 30)->index();
            $table->string('transaction_id')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('recorded_by_user_id')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['booking_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('booking_passengers');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('customer_quote_items');
        Schema::dropIfExists('customer_quote_options');
        Schema::dropIfExists('customer_quotes');
        Schema::dropIfExists('operator_quote_items');
        Schema::dropIfExists('operator_quotes');
        Schema::dropIfExists('operator_quote_requests');
        Schema::dropIfExists('aircraft_availabilities');
        Schema::dropIfExists('aircraft_rate_components');
        Schema::dropIfExists('aircraft_rates');
        Schema::dropIfExists('aircraft');
        Schema::dropIfExists('aircraft_types');
        Schema::dropIfExists('operators');
    }
};
