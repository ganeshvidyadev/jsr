<?php

namespace Tests\Feature;

use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Enums\UserRole;
use App\Jobs\SendCommunicationMessage;
use App\Mail\CommunicationMail;
use App\Models\CommunicationMessage;
use App\Models\Operator;
use App\Models\User;
use App\Services\Mailbox\MailboxClient;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class CommunicationModuleTest extends TestCase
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

    public function test_inbox_lists_messages_with_unread_state_and_filters(): void
    {
        CommunicationMessage::factory()->create(['subject' => 'Need a slot for Kedarnath', 'from_name' => 'Himalayan Heli']);
        CommunicationMessage::factory()->read()->create(['subject' => 'Invoice received']);
        CommunicationMessage::factory()->outbound()->create(['subject' => 'Outbound only']);

        $this->actingAs($this->admin())->get(route('admin.communications.inbox'))
            ->assertOk()
            ->assertSee('Need a slot for Kedarnath')
            ->assertSee('Invoice received')
            ->assertDontSee('Outbound only')
            ->assertSee('is-unread', false)
            ->assertSee('1 unread', false);

        $this->get(route('admin.communications.inbox', ['filter' => 'unread']))
            ->assertOk()->assertSee('Need a slot for Kedarnath')->assertDontSee('Invoice received');
    }

    public function test_opening_a_message_marks_it_read_and_it_can_be_marked_unread_again(): void
    {
        $message = CommunicationMessage::factory()->create(['body_html' => '<p>Hello <script>alert(1)</script>team</p>']);

        $this->actingAs($this->admin())->get(route('admin.communications.show', $message))
            ->assertOk()->assertSee('sandbox="allow-same-origin', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->assertTrue($message->fresh()->is_read);

        $this->post(route('admin.communications.toggle-read', $message))->assertRedirect(route('admin.communications.inbox'));
        $this->assertFalse($message->fresh()->is_read);
    }

    public function test_bulk_mail_queues_one_email_per_operator_with_an_address(): void
    {
        Queue::fake();
        $first = Operator::factory()->create(['email' => 'ops@alpha-heli.in']);
        $second = Operator::factory()->create(['email' => 'desk@beta-heli.in']);
        Operator::factory()->create(['email' => '']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.communications.create'))->assertOk()->assertSee('2 operators with an email address');

        $response = $this->post(route('admin.communications.store'), [
            'recipient_type' => 'operators',
            'subject' => 'Monsoon season availability',
            'body' => "Please share your fleet availability.\nThanks",
        ]);

        $messages = CommunicationMessage::query()->outbound()->get();
        $this->assertCount(2, $messages);
        $this->assertSame(1, $messages->pluck('batch_id')->unique()->count());
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $messages->pluck('operator_id')->all());
        $this->assertTrue($messages->every(fn (CommunicationMessage $message): bool => $message->status === MessageStatus::Queued && $message->sent_by_user_id === $admin->id));
        $response->assertRedirect(route('admin.communications.sent', ['batch' => $messages->first()->batch_id]));
        Queue::assertPushed(SendCommunicationMessage::class, 2);

        $this->get(route('admin.communications.sent', ['batch' => $messages->first()->batch_id]))
            ->assertOk()->assertSee($first->company_name)->assertSee('Queued')->assertSee('2 recipients');
    }

    public function test_custom_recipients_are_validated_and_each_gets_their_own_message(): void
    {
        Queue::fake();
        $this->actingAs($this->admin());

        $this->post(route('admin.communications.store'), ['recipient_type' => 'custom', 'recipients' => 'good@example.com, not-an-email', 'subject' => 'Hi', 'body' => 'Body'])
            ->assertSessionHasErrors('recipient_emails.1');
        $this->post(route('admin.communications.store'), ['recipient_type' => 'custom', 'recipients' => '', 'subject' => 'Hi', 'body' => 'Body'])
            ->assertSessionHasErrors('recipient_emails');
        $this->assertDatabaseCount('communication_messages', 0);

        $this->post(route('admin.communications.store'), ['recipient_type' => 'custom', 'recipients' => "one@example.com\ntwo@example.com", 'cc' => 'boss@example.com', 'subject' => 'Hi', 'body' => 'Body'])
            ->assertRedirect();
        $this->assertSame([['one@example.com'], ['two@example.com']], CommunicationMessage::query()->orderBy('id')->pluck('to')->all());
        $this->assertSame(['boss@example.com'], CommunicationMessage::query()->first()->cc);
        Queue::assertPushed(SendCommunicationMessage::class, 2);
    }

    public function test_send_job_marks_message_sent_or_failed(): void
    {
        Mail::fake();
        $message = CommunicationMessage::factory()->outbound()->create(['status' => MessageStatus::Queued, 'sent_at' => null, 'to' => ['ops@alpha-heli.in'], 'body_html' => 'Hello &lt;b&gt;', 'body_text' => 'Hello <b>']);

        (new SendCommunicationMessage($message))->handle();

        Mail::assertSent(CommunicationMail::class, fn (CommunicationMail $mail): bool => $mail->hasTo('ops@alpha-heli.in') && $mail->hasSubject($message->subject));
        $this->assertSame(MessageStatus::Sent, $message->fresh()->status);
        $this->assertNotNull($message->fresh()->sent_at);

        $failed = CommunicationMessage::factory()->outbound()->create(['status' => MessageStatus::Queued]);
        (new SendCommunicationMessage($failed))->failed(new RuntimeException('SMTP refused'));
        $this->assertSame(MessageStatus::Failed, $failed->fresh()->status);
        $this->assertSame('SMTP refused', $failed->fresh()->error);
    }

    public function test_reply_prefills_compose_and_links_to_the_original(): void
    {
        Queue::fake();
        $original = CommunicationMessage::factory()->create(['from_email' => 'ops@alpha-heli.in', 'subject' => 'Rate card']);
        $this->actingAs($this->admin());

        $this->get(route('admin.communications.create', ['reply_to' => $original->id]))
            ->assertOk()->assertSee('ops@alpha-heli.in')->assertSee('Re: Rate card');

        $this->post(route('admin.communications.store'), ['recipient_type' => 'custom', 'recipients' => 'ops@alpha-heli.in', 'subject' => 'Re: Rate card', 'body' => 'Thanks', 'reply_to_id' => $original->id])
            ->assertRedirect(route('admin.communications.sent'));
        $this->assertSame($original->id, CommunicationMessage::query()->outbound()->value('reply_to_id'));
    }

    public function test_inbox_sync_imports_new_messages_once_and_links_operators(): void
    {
        $operator = Operator::factory()->create(['email' => 'ops@alpha-heli.in']);
        $this->app->instance(MailboxClient::class, new class implements MailboxClient
        {
            public function fetch(int $limit): iterable
            {
                return [
                    ['uid' => '11', 'message_id' => '<abc@alpha-heli.in>', 'from_email' => 'ops@alpha-heli.in', 'from_name' => 'Alpha Ops', 'to' => ['bookings@jsr.test'], 'cc' => [], 'subject' => 'Availability', 'body_html' => '<p>Free on Friday</p>', 'body_text' => 'Free on Friday', 'received_at' => now()],
                    ['uid' => '12', 'message_id' => null, 'from_email' => 'someone@gmail.com', 'from_name' => null, 'to' => ['bookings@jsr.test'], 'cc' => [], 'subject' => '', 'body_html' => null, 'body_text' => 'Hello', 'received_at' => null],
                ];
            }
        });

        $this->artisan('communications:sync-inbox')->expectsOutput('Imported 2 new emails.')->assertSuccessful();
        $this->artisan('communications:sync-inbox')->expectsOutput('Imported 0 new emails.')->assertSuccessful();

        $this->assertSame(2, CommunicationMessage::query()->inbound()->count());
        $imported = CommunicationMessage::query()->where('message_id', '<abc@alpha-heli.in>')->firstOrFail();
        $this->assertSame($operator->id, $imported->operator_id);
        $this->assertSame(MessageDirection::Inbound, $imported->direction);
        $this->assertFalse($imported->is_read);
        $this->assertSame('(no subject)', CommunicationMessage::query()->where('message_uid', '12')->value('subject'));
    }

    public function test_inbox_sync_reports_mailbox_failures(): void
    {
        $this->app->instance(MailboxClient::class, new class implements MailboxClient
        {
            public function fetch(int $limit): iterable
            {
                throw new RuntimeException('Login failed');
            }
        });

        $this->artisan('communications:sync-inbox')->expectsOutputToContain('Login failed')->assertFailed();
    }

    public function test_unconfigured_imap_mailbox_shows_a_setup_message(): void
    {
        config(['imap.accounts.default.host' => 'localhost', 'imap.accounts.default.password' => '']);

        $this->actingAs($this->admin())->from(route('admin.communications.inbox'))
            ->post(route('admin.communications.sync'))
            ->assertRedirect(route('admin.communications.inbox'))
            ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'IMAP_HOST'));
    }

    public function test_scheduler_runs_a_queue_worker_so_queued_emails_are_sent_without_a_daemon(): void
    {
        $workerEvents = collect(app(Schedule::class)->events())
            ->filter(fn (Event $event): bool => str_contains((string) $event->command, 'queue:work --stop-when-empty'));

        $this->assertCount(1, $workerEvents);
        $this->assertSame('* * * * *', $workerEvents->first()->expression);
        $this->assertTrue($workerEvents->first()->withoutOverlapping);
    }

    public function test_only_users_with_communication_permission_can_use_the_module(): void
    {
        $message = CommunicationMessage::factory()->create();

        foreach ([UserRole::Sales, UserRole::Accounts, UserRole::Customer, UserRole::Operator] as $role) {
            $user = $this->admin($role);
            $this->actingAs($user)->get(route('admin.communications.inbox'))->assertForbidden();
            $this->get(route('admin.communications.show', $message))->assertForbidden();
            $this->post(route('admin.communications.store'), ['recipient_type' => 'operators', 'subject' => 'x', 'body' => 'y'])->assertForbidden();
        }

        $this->actingAs($this->admin(UserRole::Operations))->get(route('admin.communications.inbox'))->assertOk();
        $this->actingAs($this->admin(UserRole::Admin))->get(route('dashboard'))->assertOk()->assertSee(route('admin.communications.inbox'), false);
    }
}
