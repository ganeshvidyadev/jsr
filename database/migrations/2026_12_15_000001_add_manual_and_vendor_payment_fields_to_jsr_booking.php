<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jsr_booking', function (Blueprint $table): void {
            $table->string('payment_method', 50)->nullable()->after('payment_reference');
            $table->foreignId('marked_paid_by_user_id')->nullable()->after('paid_at')->constrained('users')->nullOnDelete();
            $table->text('payment_notes')->nullable()->after('marked_paid_by_user_id');

            $table->string('vendor_payment_status', 30)->default('unpaid')->after('payment_notes');
            $table->decimal('vendor_paid_amount', 14, 2)->nullable()->after('vendor_payment_status');
            $table->string('vendor_payment_method', 50)->nullable()->after('vendor_paid_amount');
            $table->string('vendor_payment_reference')->nullable()->after('vendor_payment_method');
            $table->timestamp('vendor_paid_at')->nullable()->after('vendor_payment_reference');
            $table->foreignId('vendor_paid_by_user_id')->nullable()->after('vendor_paid_at')->constrained('users')->nullOnDelete();
            $table->text('vendor_payment_notes')->nullable()->after('vendor_paid_by_user_id');
        });

        Schema::table('flight_deliveries', function (Blueprint $table): void {
            $table->boolean('attach_invoice')->default(false)->after('body_html');
        });
    }

    public function down(): void
    {
        Schema::table('flight_deliveries', function (Blueprint $table): void {
            $table->dropColumn('attach_invoice');
        });

        Schema::table('jsr_booking', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('vendor_paid_by_user_id');
            $table->dropConstrainedForeignId('marked_paid_by_user_id');
            $table->dropColumn([
                'payment_method',
                'payment_notes',
                'vendor_payment_status',
                'vendor_paid_amount',
                'vendor_payment_method',
                'vendor_payment_reference',
                'vendor_paid_at',
                'vendor_payment_notes',
            ]);
        });
    }
};
