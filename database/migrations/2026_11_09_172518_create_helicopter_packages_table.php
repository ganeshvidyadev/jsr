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
        Schema::create('helicopter_packages', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('package_type', 40)->index();
            $table->text('description')->nullable();
            $table->text('inclusions')->nullable();
            $table->text('exclusions')->nullable();
            $table->json('itinerary_legs')->nullable();
            $table->json('available_helipads')->nullable();
            $table->decimal('hourly_price', 14, 2)->nullable();
            $table->decimal('total_flight_hours', 8, 2)->nullable();
            $table->decimal('total_price', 14, 2)->nullable();
            $table->string('pricing_model', 30)->default('per_hour');
            $table->text('location_permission_note')->nullable();
            $table->foreignId('operator_id')->nullable()->constrained('operators')->nullOnDelete();
            $table->foreignId('aircraft_id')->nullable()->constrained('aircraft')->nullOnDelete();
            $table->string('featured_image')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('package_bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('booking_number')->unique();
            $table->foreignId('helicopter_package_id')->constrained('helicopter_packages')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('operators')->nullOnDelete();
            $table->foreignId('aircraft_id')->nullable()->constrained('aircraft')->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_email')->index();
            $table->string('customer_phone', 30)->index();
            $table->string('origin_helipad');
            $table->string('destination_venue')->nullable();
            $table->date('departure_date');
            $table->time('departure_time')->nullable();
            $table->unsignedSmallInteger('passengers')->default(1);
            $table->decimal('flight_hours', 8, 2)->default(0);
            $table->decimal('hourly_rate', 14, 2)->default(0);
            $table->decimal('base_amount', 14, 2)->default(0);
            $table->decimal('margin_amount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->string('status', 40)->default('pending_vendor_approval')->index();
            $table->string('payment_status', 30)->default('unpaid')->index();
            $table->string('payment_id')->nullable();
            $table->text('special_notes')->nullable();
            $table->text('vendor_notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('package_bookings');
        Schema::dropIfExists('helicopter_packages');
    }
};
