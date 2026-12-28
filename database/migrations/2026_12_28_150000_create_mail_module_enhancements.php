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
        Schema::create('mail_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('label', 100);
            $table->string('email')->unique();
            $table->string('from_name', 150)->nullable();
            $table->string('smtp_host')->nullable();
            $table->unsignedSmallInteger('smtp_port')->nullable();
            $table->string('smtp_encryption', 16)->nullable();
            $table->string('smtp_username')->nullable();
            $table->text('smtp_password')->nullable();
            $table->string('imap_host')->nullable();
            $table->unsignedSmallInteger('imap_port')->nullable();
            $table->string('imap_encryption', 16)->nullable();
            $table->boolean('imap_validate_cert')->default(true);
            $table->string('imap_username')->nullable();
            $table->text('imap_password')->nullable();
            $table->text('signature_html')->nullable();
            $table->boolean('is_default')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_sync_error')->nullable();
            $table->timestamps();
        });

        Schema::table('communication_messages', function (Blueprint $table): void {
            $table->foreignId('mail_account_id')->nullable()->after('direction')->constrained('mail_accounts')->nullOnDelete();
            $table->string('thread_id')->nullable()->after('message_id')->index();
            $table->string('in_reply_to')->nullable()->after('thread_id')->index();
            $table->json('references')->nullable()->after('in_reply_to');
            $table->json('bcc')->nullable()->after('cc');
            $table->boolean('is_starred')->default(false)->after('is_read')->index();
            $table->boolean('is_archived')->default(false)->after('is_starred')->index();
            $table->timestamp('trashed_at')->nullable()->after('is_archived')->index();
            $table->json('labels')->nullable()->after('trashed_at');
            $table->text('draft_recipient_input')->nullable()->after('recipient_type');
        });

        Schema::create('communication_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('communication_message_id')->constrained('communication_messages')->cascadeOnDelete();
            $table->string('disk', 40)->default('local');
            $table->string('path', 500);
            $table->string('filename');
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('content_id')->nullable();
            $table->boolean('is_inline')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('communication_attachments');

        Schema::table('communication_messages', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('mail_account_id');
            $table->dropColumn([
                'thread_id',
                'in_reply_to',
                'references',
                'bcc',
                'is_starred',
                'is_archived',
                'trashed_at',
                'labels',
                'draft_recipient_input',
            ]);
        });

        Schema::dropIfExists('mail_accounts');
    }
};
