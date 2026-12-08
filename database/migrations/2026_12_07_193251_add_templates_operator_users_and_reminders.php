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
        Schema::create('communication_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('key', 80)->nullable()->unique();
            $table->string('category', 30)->default('general')->index();
            $table->string('audience', 30)->default('custom')->index();
            $table->string('subject');
            $table->longText('body_html');
            $table->json('variables')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('communication_messages', function (Blueprint $table): void {
            $table->foreignId('communication_template_id')->nullable()->after('reply_to_id')->constrained('communication_templates')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->after('operator_id')->constrained('customers')->nullOnDelete();
            $table->string('recipient_type', 30)->nullable()->after('direction');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('operator_id')->nullable()->after('remember_token')->constrained('operators')->nullOnDelete();
            $table->string('operator_role', 30)->nullable()->after('operator_id')->index();
        });

        Schema::table('jsr_booking', function (Blueprint $table): void {
            $table->timestamp('reminder_24h_sent_at')->nullable()->after('confirmed_at');
            $table->timestamp('reminder_2h_sent_at')->nullable()->after('reminder_24h_sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jsr_booking', function (Blueprint $table): void {
            $table->dropColumn(['reminder_24h_sent_at', 'reminder_2h_sent_at']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('operator_id');
            $table->dropColumn('operator_role');
        });

        Schema::table('communication_messages', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('communication_template_id');
            $table->dropConstrainedForeignId('customer_id');
            $table->dropColumn('recipient_type');
        });

        Schema::dropIfExists('communication_templates');
    }
};
