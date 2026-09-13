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
            $table->decimal('hourly_price', 14, 2)->nullable();
            $table->decimal('minimum_hours', 8, 2)->default(1);
            $table->decimal('maximum_passenger_weight_kg', 8, 2)->nullable();
            $table->decimal('maximum_baggage_kg', 8, 2)->nullable();
            $table->foreignId('base_location_id')->nullable()->constrained('locations')->restrictOnDelete();
            $table->json('images')->nullable();
        });
        Schema::table('locations', function (Blueprint $table): void {
            $table->string('place_id')->nullable();
            $table->text('formatted_address')->nullable();
            $table->boolean('landing_approved')->default(false);
        });
        Schema::table('operators', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->restrictOnDelete();
        });
        Schema::create('aviation_services', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('aircraft_aviation_service', function (Blueprint $table): void {
            $table->foreignId('aircraft_id')->constrained()->cascadeOnDelete();
            $table->foreignId('aviation_service_id')->constrained()->cascadeOnDelete();
            $table->primary(['aircraft_id', 'aviation_service_id']);
        });
        Schema::create('flight_settings', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->text('value')->nullable();
        });
        Schema::create('flight_quotations', function (Blueprint $table): void {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('aviation_service_id')->constrained()->restrictOnDelete();
            $table->foreignId('aircraft_id')->constrained()->restrictOnDelete();
            $table->string('customer_name');
            $table->string('email');
            $table->string('mobile', 30);
            $table->string('trip_type', 20);
            $table->json('pickup');
            $table->json('dropoff');
            $table->dateTime('departure_at');
            $table->dateTime('return_at')->nullable();
            $table->unsignedSmallInteger('passengers');
            $table->decimal('passenger_weight_kg', 8, 2);
            $table->decimal('baggage_kg', 8, 2);
            $table->char('currency', 3)->default('INR');
            $table->string('status', 50)->index();
            $table->unsignedBigInteger('approved_revision_id')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });
        Schema::create('flight_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('flight_quotation_id')->constrained()->restrictOnDelete();
            $table->foreignId('operator_id')->constrained()->restrictOnDelete();
            $table->string('status', 30)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->unique(['flight_quotation_id', 'operator_id']);
        });
        Schema::create('flight_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('flight_quotation_id')->constrained()->restrictOnDelete();
            $table->foreignId('flight_assignment_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('aircraft_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('number');
            $table->string('kind', 20);
            $table->decimal('air_distance_km', 12, 3);
            $table->decimal('flight_hours', 10, 4);
            $table->decimal('billable_hours', 10, 4);
            $table->decimal('ferry_hours', 10, 4);
            $table->decimal('hourly_price', 14, 2);
            $table->decimal('total', 14, 2);
            $table->char('currency', 3);
            $table->boolean('permission_required');
            $table->boolean('permission_cost_unknown')->default(false);
            $table->boolean('availability_confirmed')->default(false);
            $table->text('notes')->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->json('snapshot');
            $table->timestamps();
            $table->unique(['flight_quotation_id', 'number']);
        });
        Schema::create('flight_charges', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('flight_revision_id')->constrained()->restrictOnDelete();
            $table->string('code', 40);
            $table->string('label');
            $table->decimal('amount', 14, 2);
            $table->unique(['flight_revision_id', 'code']);
        });
        Schema::create('flight_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('flight_quotation_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('flight_revision_id')->constrained()->restrictOnDelete();
            $table->string('reference')->unique();
            $table->string('gateway_order_id')->nullable()->unique();
            $table->string('gateway_payment_id')->nullable()->unique();
            $table->string('gateway_refund_id')->nullable()->unique();
            $table->string('status', 50);
            $table->decimal('amount', 14, 2);
            $table->decimal('refunded_amount', 14, 2)->default(0);
            $table->char('currency', 3);
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
        Schema::create('flight_bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('flight_quotation_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('flight_payment_id')->unique()->constrained()->restrictOnDelete();
            $table->string('number')->unique();
            $table->string('invoice_number')->unique();
            $table->string('status', 50);
            $table->json('instructions')->nullable();
            $table->json('company_snapshot');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('flight_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('flight_quotation_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('role', 30);
            $table->string('from_status', 50)->nullable();
            $table->string('to_status', 50)->nullable();
            $table->string('action');
            $table->text('reason')->nullable();
            $table->timestamp('created_at');
        });
        Schema::create('flight_webhook_events', function (Blueprint $table): void {
            $table->string('event_id')->primary();
            $table->string('event_type');
            $table->timestamp('created_at');
        });
        Schema::create('flight_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('flight_revision_id')->constrained()->restrictOnDelete();
            $table->string('path');
            $table->string('name');
            $table->timestamp('created_at');
        });
        Schema::create('flight_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('flight_quotation_id')->constrained()->restrictOnDelete();
            $table->foreignId('flight_assignment_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('recipient');
            $table->string('audience', 20);
            $table->string('subject');
            $table->text('message');
            $table->string('deduplication_key')->unique();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('available_at');
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['flight_deliveries', 'flight_documents', 'flight_webhook_events', 'flight_events', 'flight_bookings', 'flight_payments', 'flight_charges', 'flight_revisions', 'flight_assignments', 'flight_quotations', 'flight_settings', 'aircraft_aviation_service', 'aviation_services'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('operators', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
        });
        Schema::table('locations', function (Blueprint $table): void {
            $table->dropColumn(['place_id', 'formatted_address', 'landing_approved']);
        });
        Schema::table('aircraft', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('base_location_id');
            $table->dropColumn(['hourly_price', 'minimum_hours', 'maximum_passenger_weight_kg', 'maximum_baggage_kg', 'images']);
        });
    }
};
