<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Consolidates every booking pipeline (instant quotation, bespoke charter and
 * helicopter packages) into the single `jsr_booking` table with ordered
 * stops in `jsr_booking_locations`. Existing booking rows were test data and
 * are intentionally not migrated. The workflow child tables are recreated so
 * that they reference `jsr_booking_id`.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $legacyTables = [
        'flight_deliveries', 'flight_documents', 'flight_events', 'flight_bookings', 'flight_payments',
        'flight_charges', 'flight_revisions', 'flight_assignments', 'flight_quotations',
        'package_bookings',
        'payments', 'booking_passengers', 'bookings',
        'customer_quote_items', 'customer_quote_options', 'customer_quotes',
        'operator_quote_items', 'operator_quotes', 'operator_quote_requests',
        'charter_request_segments', 'charter_requests',
    ];

    public function up(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ($this->legacyTables as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        Schema::create('jsr_booking', function (Blueprint $table): void {
            $table->id();
            $table->string('reference')->unique();
            $table->string('booking_type', 20)->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('email');
            $table->string('mobile', 30);
            $table->foreignId('aviation_service_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('helicopter_package_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('aircraft_type_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('aircraft_id')->nullable()->constrained('aircraft')->nullOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained()->nullOnDelete();
            $table->string('trip_type', 20)->default('one-way');
            $table->dateTime('departure_at');
            $table->dateTime('return_at')->nullable();
            $table->unsignedSmallInteger('passengers');
            $table->decimal('passenger_weight_kg', 8, 2)->default(0);
            $table->decimal('baggage_kg', 8, 2)->default(0);
            $table->decimal('flight_hours', 10, 2)->nullable();
            $table->decimal('hourly_rate', 14, 2)->nullable();
            $table->decimal('base_amount', 14, 2)->nullable();
            $table->decimal('margin_amount', 14, 2)->nullable();
            $table->decimal('tax_amount', 14, 2)->nullable();
            $table->decimal('total_amount', 14, 2)->nullable();
            $table->char('currency', 3)->default('INR');
            $table->string('status', 50)->index();
            $table->string('payment_status', 30)->default('unpaid');
            $table->string('payment_reference')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedBigInteger('approved_revision_id')->nullable();
            $table->boolean('permission_required')->default(false);
            $table->string('booking_number')->nullable()->unique();
            $table->string('invoice_number')->nullable()->unique();
            $table->json('instructions')->nullable();
            $table->json('company_snapshot')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->text('customer_notes')->nullable();
            $table->text('vendor_notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('jsr_booking_locations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jsr_booking_id')->constrained('jsr_booking')->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 20);
            $table->string('name');
            $table->text('formatted_address')->nullable();
            $table->string('place_id')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->nullable();
            $table->boolean('permission_required')->default(false);
            $table->timestamps();
            $table->unique(['jsr_booking_id', 'sequence']);
        });

        Schema::create('flight_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jsr_booking_id')->constrained('jsr_booking')->restrictOnDelete();
            $table->foreignId('operator_id')->constrained()->restrictOnDelete();
            $table->string('status', 30)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->unique(['jsr_booking_id', 'operator_id']);
        });

        Schema::create('flight_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jsr_booking_id')->constrained('jsr_booking')->restrictOnDelete();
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
            $table->unique(['jsr_booking_id', 'number']);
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
            $table->foreignId('jsr_booking_id')->unique()->constrained('jsr_booking')->restrictOnDelete();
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

        Schema::create('flight_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jsr_booking_id')->nullable()->constrained('jsr_booking')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('role', 30);
            $table->string('from_status', 50)->nullable();
            $table->string('to_status', 50)->nullable();
            $table->string('action');
            $table->text('reason')->nullable();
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
            $table->foreignId('jsr_booking_id')->constrained('jsr_booking')->restrictOnDelete();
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
     * The legacy booking tables are not restored: their data was test-only.
     */
    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (['flight_deliveries', 'flight_documents', 'flight_events', 'flight_payments', 'flight_charges', 'flight_revisions', 'flight_assignments', 'jsr_booking_locations', 'jsr_booking'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
    }
};
