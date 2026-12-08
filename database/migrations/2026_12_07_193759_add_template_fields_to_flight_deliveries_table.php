<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flight_deliveries', function (Blueprint $table): void {
            $table->string('template_key', 80)->nullable()->after('audience');
            $table->longText('body_html')->nullable()->after('message');
        });
    }

    public function down(): void
    {
        Schema::table('flight_deliveries', function (Blueprint $table): void {
            $table->dropColumn(['template_key', 'body_html']);
        });
    }
};
