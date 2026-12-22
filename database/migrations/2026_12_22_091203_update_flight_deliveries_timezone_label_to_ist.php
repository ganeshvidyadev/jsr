<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('flight_deliveries')
            ->where('subject', 'like', '% UTC%')
            ->orWhere('body_html', 'like', '% UTC%')
            ->orderBy('id')
            ->chunkById(100, function ($deliveries): void {
                foreach ($deliveries as $delivery) {
                    $subject = $delivery->subject !== null
                        ? preg_replace('/\b(\d{2}:\d{2}) UTC\b/', '$1 IST', $delivery->subject)
                        : null;
                    $bodyHtml = $delivery->body_html !== null
                        ? preg_replace('/\b(\d{2}:\d{2}) UTC\b/', '$1 IST', $delivery->body_html)
                        : null;

                    if ($subject !== $delivery->subject || $bodyHtml !== $delivery->body_html) {
                        DB::table('flight_deliveries')
                            ->where('id', $delivery->id)
                            ->update([
                                'subject' => $subject,
                                'body_html' => $bodyHtml,
                            ]);
                    }
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // One-way data migration: reverting would corrupt IST timestamps created after switching timezone.
    }
};
