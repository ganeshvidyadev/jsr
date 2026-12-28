<?php

namespace Tests\Feature;

use App\Enums\MessageStatus;
use App\Enums\UserRole;
use App\Jobs\SendCommunicationMessage;
use App\Mail\CommunicationMail;
use App\Models\CommunicationMessage;
use App\Models\MailAccount;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommunicationEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function admin(UserRole $role = UserRole::Admin): User
    {
        $user = User::factory()->create();
        $user->assignRole($role->value);

        return $user;
    }

    public function test_sent_mail_renders_branded_html_design_in_show_view_with_sender_signature(): void
    {
        $account = MailAccount::factory()->default()->create([
            'label' => 'Bookings Desk',
            'email' => 'bookings@jsraviation.co.in',
            'from_name' => 'JSR Aviation Bookings',
            'signature_html' => '<p>Warm regards,<br><strong>Bookings Desk</strong></p>',
        ]);

        $sent = CommunicationMessage::factory()->outbound()->create([
            'mail_account_id' => $account->id,
            'from_email' => 'bookings@jsraviation.co.in',
            'from_name' => 'JSR Aviation Bookings',
            'to' => ['client@example.com'],
            'subject' => 'Your Charter Confirmation',
            'body_html' => '<p>Hello <strong>Aarav</strong>, your flight is confirmed.</p>',
            'body_text' => 'Hello Aarav, your flight is confirmed.',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.communications.show', $sent))
            ->assertOk()
            ->assertSee('Sent email preview', false)
            ->assertSee('images/logo-transparent.png', false)
            ->assertSee('bookings@jsraviation.co.in', false)
            ->assertSee('Bookings Desk', false)
            ->assertSee('Plain text', false)
            ->assertSee('Quick Reply', false);

        $mailable = new CommunicationMail($sent->fresh('mailAccount'));
        $this->assertTrue($mailable->envelope()->from->address === 'bookings@jsraviation.co.in');
        $mailable->assertSeeInHtml('Bookings Desk');
        $mailable->assertSeeInHtml('Hello <strong>Aarav</strong>', false);
    }

    public function test_admin_can_add_switch_and_send_from_multiple_mail_accounts(): void
    {
        Queue::fake();
        Mail::fake();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.communications.accounts.store'), [
            'label' => 'Info Desk',
            'email' => 'info@jsraviation.co.in',
            'from_name' => 'JSR Info',
            'is_default' => '1',
            'is_active' => '1',
        ])->assertRedirect(route('admin.communications.accounts.index'));

        $this->post(route('admin.communications.accounts.store'), [
            'label' => 'Bookings Desk',
            'email' => 'bookings@jsraviation.co.in',
            'from_name' => 'JSR Bookings',
            'is_active' => '1',
        ])->assertRedirect(route('admin.communications.accounts.index'));

        $info = MailAccount::query()->where('email', 'info@jsraviation.co.in')->firstOrFail();
        $bookings = MailAccount::query()->where('email', 'bookings@jsraviation.co.in')->firstOrFail();
        $this->assertTrue($info->is_default);
        $this->assertFalse($bookings->is_default);

        // Make bookings the default sending account
        $this->post(route('admin.communications.accounts.default', $bookings))->assertRedirect();
        $this->assertFalse($info->fresh()->is_default);
        $this->assertTrue($bookings->fresh()->is_default);

        // Switch mailbox view filter to bookings
        CommunicationMessage::factory()->create(['mail_account_id' => $info->id, 'subject' => 'Info Only Mail']);
        CommunicationMessage::factory()->create(['mail_account_id' => $bookings->id, 'subject' => 'Bookings Only Mail']);

        $this->from(route('admin.communications.inbox'))
            ->post(route('admin.communications.accounts.switch'), ['account_id' => $bookings->id])
            ->assertRedirect(route('admin.communications.inbox'));

        $this->get(route('admin.communications.inbox'))
            ->assertOk()
            ->assertSee('Bookings Only Mail')
            ->assertDontSee('Info Only Mail');

        // Send an email explicitly from bookings@jsraviation.co.in with BCC
        $this->post(route('admin.communications.store'), [
            'mail_account_id' => $bookings->id,
            'recipient_type' => 'custom',
            'recipients' => 'vip@client.in',
            'cc' => 'ops@client.in',
            'bcc' => 'audit@jsraviation.co.in',
            'subject' => 'Heli Booking',
            'body_html' => '<p>Confirmed!</p>',
        ])->assertRedirect();

        $outbound = CommunicationMessage::query()->outbound()->latest('id')->firstOrFail();
        $this->assertSame($bookings->id, $outbound->mail_account_id);
        $this->assertSame('bookings@jsraviation.co.in', $outbound->from_email);
        $this->assertSame(['audit@jsraviation.co.in'], $outbound->bcc);

        (new SendCommunicationMessage($outbound))->handle();
        Mail::assertSent(CommunicationMail::class, function (CommunicationMail $mail): bool {
            return $mail->hasFrom('bookings@jsraviation.co.in')
                && $mail->hasTo('vip@client.in')
                && $mail->hasCc('ops@client.in')
                && $mail->hasBcc('audit@jsraviation.co.in');
        });
    }

    public function test_quick_reply_reply_all_and_forward_thread_messages(): void
    {
        Queue::fake();
        $admin = $this->admin();
        $bookings = MailAccount::factory()->default()->create(['email' => 'bookings@jsraviation.co.in']);

        $original = CommunicationMessage::factory()->create([
            'mail_account_id' => $bookings->id,
            'message_id' => '<orig-1@client.in>',
            'thread_id' => '<orig-1@client.in>',
            'from_email' => 'sender@client.in',
            'to' => ['bookings@jsraviation.co.in', 'partner@heli.in'],
            'cc' => ['manager@client.in'],
            'subject' => 'Charter quote needed',
            'body_html' => '<p>Need Bell 407 for Friday.</p>',
            'body_text' => 'Need Bell 407 for Friday.',
        ]);

        // Reply All excludes own mailbox
        $this->actingAs($admin)
            ->get(route('admin.communications.create', ['reply_to' => $original->id, 'mode' => 'reply_all']))
            ->assertOk()
            ->assertSee('sender@client.in')
            ->assertSee('partner@heli.in')
            ->assertSee('manager@client.in')
            ->assertSee('Re: Charter quote needed');

        // Forward prefills Fwd:
        $this->get(route('admin.communications.create', ['reply_to' => $original->id, 'mode' => 'forward']))
            ->assertOk()
            ->assertSee('Fwd: Charter quote needed')
            ->assertSee('Forwarded message');

        // Inline Quick Reply stays in thread and links thread_id / in_reply_to
        $this->post(route('admin.communications.store'), [
            'mail_account_id' => $bookings->id,
            'recipient_type' => 'custom',
            'recipients' => 'sender@client.in',
            'reply_to_id' => $original->id,
            'redirect_to_thread' => '1',
            'subject' => 'Re: Charter quote needed',
            'body' => 'Bell 407 is available for Friday.',
        ])->assertRedirect(route('admin.communications.show', $original));

        $reply = CommunicationMessage::query()->outbound()->firstOrFail();
        $this->assertSame('<orig-1@client.in>', $reply->thread_id);
        $this->assertSame('<orig-1@client.in>', $reply->in_reply_to);
        $this->assertSame($original->id, $reply->reply_to_id);

        // Thread view shows both original and reply
        $this->get(route('admin.communications.show', $original))
            ->assertOk()
            ->assertSee('2 messages')
            ->assertSee('Need Bell 407 for Friday.')
            ->assertSee('Bell 407 is available for Friday.');
    }

    public function test_drafts_can_be_saved_resumed_and_sent(): void
    {
        Queue::fake();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.communications.store'), [
            'action' => 'draft',
            'recipient_type' => 'custom',
            'recipients' => 'client@example.com',
            'subject' => 'Draft Charter Proposal',
            'body_html' => '<p>Work in progress</p>',
        ])->assertRedirect(route('admin.communications.drafts'));

        $draft = CommunicationMessage::query()->drafts()->firstOrFail();
        $this->assertSame(MessageStatus::Draft, $draft->status);

        $this->get(route('admin.communications.drafts'))
            ->assertOk()
            ->assertSee('Draft Charter Proposal');

        // Send the saved draft
        $this->post(route('admin.communications.store'), [
            'action' => 'send',
            'draft_id' => $draft->id,
            'recipient_type' => 'custom',
            'recipients' => 'client@example.com',
            'subject' => 'Final Charter Proposal',
            'body_html' => '<p>Ready to send!</p>',
        ])->assertRedirect(route('admin.communications.sent'));

        $draft->refresh();
        $this->assertSame(MessageStatus::Queued, $draft->status);
        $this->assertSame('Final Charter Proposal', $draft->subject);
        Queue::assertPushed(SendCommunicationMessage::class, 1);
    }

    public function test_star_archive_labels_trash_restore_and_bulk_actions(): void
    {
        $admin = $this->admin();
        $first = CommunicationMessage::factory()->create(['subject' => 'First Important Mail']);
        $second = CommunicationMessage::factory()->create(['subject' => 'Second Mail']);

        $this->actingAs($admin)->post(route('admin.communications.toggle-star', $first))->assertRedirect();
        $this->assertTrue($first->fresh()->is_starred);
        $this->get(route('admin.communications.starred'))->assertOk()->assertSee('First Important Mail')->assertDontSee('Second Mail');

        $this->post(route('admin.communications.labels.update', $first), ['labels' => ['booking', 'vip']])->assertRedirect();
        $this->assertSame(['booking', 'vip'], $first->fresh()->labels);
        $this->get(route('admin.communications.inbox', ['label' => 'booking']))->assertOk()->assertSee('First Important Mail')->assertDontSee('Second Mail');

        $this->post(route('admin.communications.toggle-archive', $second))->assertRedirect(route('admin.communications.inbox'));
        $this->assertTrue($second->fresh()->is_archived);
        $this->get(route('admin.communications.archive'))->assertOk()->assertSee('Second Mail');

        $this->post(route('admin.communications.bulk-action'), [
            'action' => 'trash',
            'message_ids' => [$first->id],
        ])->assertRedirect();
        $this->assertNotNull($first->fresh()->trashed_at);
        $this->get(route('admin.communications.trash'))->assertOk()->assertSee('First Important Mail');

        $this->post(route('admin.communications.restore', $first))->assertRedirect();
        $this->assertNull($first->fresh()->trashed_at);
    }

    public function test_attachments_upload_attach_and_download_behind_permission(): void
    {
        Storage::fake('local');
        Queue::fake();
        $admin = $this->admin();
        $file = UploadedFile::fake()->create('itinerary.pdf', 120, 'application/pdf');

        $this->actingAs($admin)->post(route('admin.communications.store'), [
            'recipient_type' => 'custom',
            'recipients' => 'client@example.com',
            'subject' => 'Itinerary Attached',
            'body_html' => '<p>Please find attached.</p>',
            'attachments' => [$file],
        ])->assertRedirect();

        $message = CommunicationMessage::query()->outbound()->with('attachments')->firstOrFail();
        $this->assertCount(1, $message->attachments);
        $attachment = $message->attachments->first();
        Storage::disk('local')->assertExists($attachment->path);

        $this->get(route('admin.communications.attachments.download', [$message, $attachment]))
            ->assertOk()
            ->assertDownload('itinerary.pdf');

        $mailable = new CommunicationMail($message);
        $this->assertCount(1, $mailable->attachments());

        // Non-privileged role cannot download attachment
        $this->actingAs($this->admin(UserRole::Sales))
            ->get(route('admin.communications.attachments.download', [$message, $attachment]))
            ->assertForbidden();
    }
}
