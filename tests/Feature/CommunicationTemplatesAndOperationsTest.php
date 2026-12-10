<?php

namespace Tests\Feature;

use App\Enums\BookingMailEvent;
use App\Enums\FlightStatus;
use App\Enums\LocationType;
use App\Enums\OperatorStatus;
use App\Enums\OperatorUserRole;
use App\Enums\UserRole;
use App\Jobs\SendCommunicationMessage;
use App\Mail\TemplatedBookingMail;
use App\Models\Aircraft;
use App\Models\AircraftType;
use App\Models\AviationService;
use App\Models\CommunicationMessage;
use App\Models\CommunicationTemplate;
use App\Models\Customer;
use App\Models\JsrBooking;
use App\Models\Location;
use App\Models\Operator;
use App\Models\User;
use App\Services\CommunicationTemplateService;
use App\Services\FlightWorkflowService;
use Database\Seeders\CommunicationTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CommunicationTemplatesAndOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(CommunicationTemplateSeeder::class);
    }

    private function userWithRole(UserRole $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->assignRole($role->value);

        return $user;
    }

    public function test_admin_can_create_and_edit_html_email_template_with_variables(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);

        $this->actingAs($admin)
            ->get(route('admin.communications.templates.create'))
            ->assertOk()
            ->assertSee('data-html-editor="body_html"', false);

        $createResponse = $this->post(route('admin.communications.templates.store'), [
            'name' => 'Festival Charter Offer',
            'audience' => 'custom',
            'subject' => 'Special Offer {{offer_code}} for {{recipient_name}}',
            'body_html' => '<p>Hello <strong>{{recipient_name}}</strong>,<script>alert(1)</script> use code <code>{{offer_code}}</code>.</p>',
            'variables_text' => 'recipient_name, offer_code',
            'is_active' => '1',
        ]);

        $template = CommunicationTemplate::query()->where('name', 'Festival Charter Offer')->firstOrFail();
        $createResponse->assertRedirect(route('admin.communications.templates.edit', $template));

        $this->assertStringNotContainsString('<script>', $template->body_html);
        $this->assertEqualsCanonicalizing(['recipient_name', 'offer_code'], $template->variables);

        $this->put(route('admin.communications.templates.update', $template), [
            'name' => 'Festival Charter Offer v2',
            'audience' => 'operators',
            'subject' => 'Updated Offer {{offer_code}} for {{company_name}}',
            'body_html' => '<p>Dear {{company_name}}, contact {{contact_person}}.</p>',
            'variables_text' => 'offer_code',
            'is_active' => '1',
        ])->assertRedirect(route('admin.communications.templates.index'));

        $template->refresh();
        $this->assertSame('Festival Charter Offer v2', $template->name);
        $this->assertEqualsCanonicalizing(['offer_code', 'company_name', 'contact_person'], $template->variables);
    }

    public function test_single_and_bulk_send_substitute_dynamic_variables_per_audience(): void
    {
        Queue::fake();
        $admin = $this->userWithRole(UserRole::Admin, ['name' => 'Admin Chief', 'email' => 'admin-chief@jsr.test']);
        $sales = $this->userWithRole(UserRole::Sales, ['name' => 'Sales Lead', 'email' => 'sales-lead@jsr.test']);

        $template = CommunicationTemplate::query()->create([
            'name' => 'Universal Greeting',
            'category' => 'general',
            'audience' => 'custom',
            'subject' => 'Hello {{recipient_name}} {{company_name}} {{customer_name}} {{name}}',
            'body_html' => '<p>Code {{promo}} for {{company_name}} {{customer_name}} {{name}} {{recipient_name}}</p>',
            'variables' => ['recipient_name', 'company_name', 'customer_name', 'name', 'promo'],
            'is_active' => true,
        ]);

        // 1. Single custom email with manual variables
        $this->actingAs($admin)->post(route('admin.communications.store'), [
            'recipient_type' => 'custom',
            'recipients' => 'vip@client.in',
            'template_id' => $template->id,
            'subject' => 'Offer {{promo}} for {{recipient_name}}',
            'body_html' => '<p>Hi <strong>{{recipient_name}}</strong>, code {{promo}}.</p>',
            'variables' => ['recipient_name' => 'Aarav', 'promo' => 'HELI10'],
        ])->assertRedirect();

        $single = CommunicationMessage::query()->latest('id')->firstOrFail();
        $this->assertSame('Offer HELI10 for Aarav', $single->subject);
        $this->assertStringContainsString('Hi <strong>Aarav</strong>, code HELI10.', $single->body_html);

        // 2. Bulk send to operators (dynamic from operators table)
        $op1 = Operator::factory()->create(['company_name' => 'Alpha Heli', 'contact_person' => 'Capt Alpha', 'email' => 'alpha@ops.in']);
        $op2 = Operator::factory()->create(['company_name' => 'Beta Rotors', 'contact_person' => 'Capt Beta', 'email' => 'beta@ops.in']);

        $this->post(route('admin.communications.store'), [
            'recipient_type' => 'operators',
            'template_id' => $template->id,
            'subject' => 'Dispatch Update for {{company_name}}',
            'body_html' => '<p>Dear {{contact_person}} at {{company_name}}, ref {{promo}}.</p>',
            'variables' => ['promo' => 'MONSOON26'],
        ])->assertRedirect();

        $opMsgs = CommunicationMessage::query()->where('recipient_type', 'operators')->get();
        $this->assertCount(2, $opMsgs);
        $alphaMsg = $opMsgs->firstWhere('operator_id', $op1->id);
        $betaMsg = $opMsgs->firstWhere('operator_id', $op2->id);
        $this->assertSame('Dispatch Update for Alpha Heli', $alphaMsg->subject);
        $this->assertStringContainsString('Dear Capt Alpha at Alpha Heli, ref MONSOON26.', $alphaMsg->body_html);
        $this->assertStringContainsString('Dear Capt Beta at Beta Rotors, ref MONSOON26.', $betaMsg->body_html);

        // 3. Bulk send to customers (dynamic from customers + customer users)
        $custUser = $this->userWithRole(UserRole::Customer, ['name' => 'Neha Kapoor', 'email' => 'neha@cust.in']);
        Customer::factory()->create([
            'user_id' => $custUser->id,
            'first_name' => 'Neha',
            'last_name' => 'Kapoor',
            'city' => 'Mumbai',
            'email' => 'neha@cust.in',
        ]);
        $this->userWithRole(UserRole::Customer, ['name' => 'Rohan User', 'email' => 'rohan@cust.in']);

        $this->post(route('admin.communications.store'), [
            'recipient_type' => 'customers',
            'subject' => 'Greetings {{customer_name}}',
            'body_html' => '<p>Hello {{customer_name}} in {{city}}!</p>',
        ])->assertRedirect();

        $custMsgs = CommunicationMessage::query()->where('recipient_type', 'customers')->get();
        $this->assertCount(2, $custMsgs);
        $this->assertTrue($custMsgs->contains(fn ($m) => $m->subject === 'Greetings Neha Kapoor' && str_contains($m->body_html, 'in Mumbai!')));
        $this->assertTrue($custMsgs->contains(fn ($m) => $m->subject === 'Greetings Rohan User'));

        // 4. Bulk send to website staff users (admin, sales)
        $this->post(route('admin.communications.store'), [
            'recipient_type' => 'users',
            'user_roles' => ['admin', 'sales'],
            'subject' => 'Staff Memo for {{name}} ({{role}})',
            'body_html' => '<p>Hi {{name}}, your role is {{role}}.</p>',
        ])->assertRedirect();

        $userMsgs = CommunicationMessage::query()->where('recipient_type', 'users')->get();
        $this->assertCount(2, $userMsgs);
        $this->assertTrue($userMsgs->contains(fn ($m) => $m->subject === 'Staff Memo for Admin Chief (Admin)'));
        $this->assertTrue($userMsgs->contains(fn ($m) => $m->subject === 'Staff Memo for Sales Lead (Sales)'));
        Queue::assertPushed(SendCommunicationMessage::class, 7);
    }

    public function test_booking_workflow_templates_and_24h_2h_reminder_cron(): void
    {
        Mail::fake();
        $admin = $this->userWithRole(UserRole::Admin);

        $this->actingAs($admin)
            ->get(route('admin.communications.workflows'))
            ->assertOk()
            ->assertSee('Booking Request to Operator')
            ->assertSee('24 Hours Before Departure Reminder (Cron)')
            ->assertSee('2 Hours Before Departure Reminder (Cron)');

        $booking24h = JsrBooking::factory()->package()->create([
            'booking_number' => 'HPB-2026-REM24H',
            'reference' => 'HPB-2026-REM24H',
            'customer_name' => 'Priya 24h',
            'email' => 'priya24@example.com',
            'status' => FlightStatus::BookingConfirmed,
            'departure_at' => now()->addHours(20),
        ]);

        $booking2h = JsrBooking::factory()->package()->create([
            'booking_number' => 'HPB-2026-REM02H',
            'reference' => 'HPB-2026-REM02H',
            'customer_name' => 'Vikram 2h',
            'email' => 'vikram2@example.com',
            'status' => FlightStatus::BookingConfirmed,
            'departure_at' => now()->addMinutes(90),
        ]);

        $this->artisan('flights:send-reminders')
            ->expectsOutput('Sent 1 24-hour reminders and 1 2-hour reminders.')
            ->assertSuccessful();

        Mail::assertSent(TemplatedBookingMail::class, fn (TemplatedBookingMail $mail): bool => $mail->hasTo('priya24@example.com') && str_contains($mail->mailSubject, '24 Hours'));
        Mail::assertSent(TemplatedBookingMail::class, fn (TemplatedBookingMail $mail): bool => $mail->hasTo('vikram2@example.com') && str_contains($mail->mailSubject, '2 Hours'));

        $this->assertNotNull($booking24h->fresh()->reminder_24h_sent_at);
        $this->assertNotNull($booking2h->fresh()->reminder_2h_sent_at);

        // Second run must be idempotent
        $this->artisan('flights:send-reminders')
            ->expectsOutput('Sent 0 24-hour reminders and 0 2-hour reminders.')
            ->assertSuccessful();

        $reminderSchedule = collect(app(Schedule::class)->events())
            ->filter(fn (Event $event): bool => str_contains((string) $event->command, 'flights:send-reminders'));
        $this->assertCount(1, $reminderSchedule);
    }

    public function test_admin_super_admin_and_sales_can_accept_quotation_on_behalf_of_operator(): void
    {
        $sales = $this->userWithRole(UserRole::Sales);
        $operatorUser = $this->userWithRole(UserRole::Operator);
        $operator = Operator::factory()->create(['status' => OperatorStatus::Verified, 'user_id' => $operatorUser->id]);
        $pickup = Location::factory()->create(['name' => 'Origin Airport', 'latitude' => 0, 'longitude' => 0, 'location_type' => 'airport']);
        $dropoff = Location::factory()->create(['name' => 'Dest Airport', 'latitude' => 0, 'longitude' => 1, 'location_type' => 'airport']);
        $service = AviationService::factory()->create();
        $aircraft = Aircraft::factory()->create([
            'operator_id' => $operator->id,
            'hourly_price' => '100000.00',
            'minimum_hours' => '2.00',
            'cruise_speed_kmh' => 200,
            'maximum_passenger_weight_kg' => 500,
            'maximum_baggage_kg' => 50,
            'base_location_id' => $pickup->id,
        ]);
        $aircraft->services()->attach($service);

        $workflow = app(FlightWorkflowService::class);
        $quotation = $workflow->estimate([
            'aviation_service_id' => $service->id,
            'aircraft_type_id' => $aircraft->aircraft_type_id,
            'trip_type' => 'one-way',
            'stops' => [['location_id' => $pickup->id], ['location_id' => $dropoff->id]],
            'departure_date' => now()->addDays(4)->toDateString(),
            'departure_time' => '12:00',
            'passengers' => 4,
            'passenger_weight_kg' => '260',
            'baggage_kg' => '20',
            'customer_name' => 'Client OnBehalf',
            'email' => 'client-behalf@example.com',
            'mobile' => '9876543210',
        ]);
        $workflow->submit($quotation);

        $this->actingAs($sales)->get(route('admin.flights.show', $quotation))
            ->assertOk()
            ->assertSee('Accept & Update Quotation on Behalf of Operator');

        // Customize approved quotation template to ensure it drives the queued customer mail
        CommunicationTemplate::query()
            ->where('key', BookingMailEvent::QuotationApprovedContinue->value)
            ->update(['subject' => 'Custom Approved Quote {{reference}}']);

        $this->actingAs($sales)->post(route('admin.flights.operator-quote', $quotation), [
            'operator_id' => $operator->id,
            'aircraft_id' => $aircraft->id,
            'hourly_price' => '125000.00',
            'flight_hours' => 2,
            'ferry_hours' => 0.5,
            'availability_confirmed' => '1',
            'valid_until' => now()->addDay()->format('Y-m-d H:i:s'),
            'notes' => 'Accepted on behalf of operator per email confirmation',
            'charges' => [
                'positioning' => '10000.00',
                'landing' => '2000.00',
                'airport_handling' => '0.00',
                'ground_handling' => '0.00',
                'crew' => '0.00',
                'waiting' => '0.00',
                'permission' => '0.00',
                'brokerage' => '15000.00',
                'other' => '0.00',
                'tax' => '0.00',
            ],
        ])->assertRedirect();

        $quotation->refresh();
        $this->assertSame(FlightStatus::CustomerApprovalPending, $quotation->status);
        $this->assertSame('277000.00', $quotation->total_amount);

        $this->assertDatabaseHas('flight_deliveries', [
            'jsr_booking_id' => $quotation->id,
            'audience' => 'customer',
            'subject' => 'Custom Approved Quote '.$quotation->reference,
        ]);

        // Accounts user cannot perform on-behalf operator acceptance
        $accounts = $this->userWithRole(UserRole::Accounts);
        $this->actingAs($accounts)->post(route('admin.flights.operator-quote', $quotation), [])->assertForbidden();
    }

    public function test_sidebar_has_toggle_controls_and_persistence(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('sidebar-collapse-btn', false)
            ->assertSee('sidebar-expand-btn', false)
            ->assertSee('jsr_sidebar_collapsed', false);
    }

    public function test_csv_bulk_import_for_operators_aircraft_and_locations(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $this->actingAs($admin);

        // 1. Operators CSV add + update
        $existingOp = Operator::factory()->create([
            'operator_number' => 'OP-EXIST-1',
            'company_name' => 'Old Co Name',
            'email' => 'old@heli.in',
        ]);

        $operatorCsv = implode("\n", [
            'operator_number,company_name,contact_person,phone,email,city,country,base_location,status',
            'OP-EXIST-1,Updated Heli Co,Capt Updated,9999900001,old@heli.in,Mumbai,India,Juhu Aerodrome,verified',
            ',New Sky Helicopters,Capt Sky,9999900002,sky@heli.in,Delhi,India,IGI Airport,verified',
        ]);

        $this->post(route('admin.operators.import'), [
            'csv_file' => UploadedFile::fake()->createWithContent('operators.csv', $operatorCsv),
        ])->assertRedirect(route('admin.operators.index'))
            ->assertSessionHas('status', 'CSV import complete: 1 added, 1 updated.');

        $this->assertSame('Updated Heli Co', $existingOp->fresh()->company_name);
        $this->assertSame(OperatorStatus::Verified, $existingOp->fresh()->status);
        $this->assertDatabaseHas('operators', ['company_name' => 'New Sky Helicopters', 'email' => 'sky@heli.in']);
        $this->get(route('admin.operators.import-sample'))->assertOk();

        // 2. Aircraft CSV add + update
        $type = AircraftType::query()->create(['name' => 'Bell 407', 'seat_capacity' => 6, 'max_range_km' => 600, 'is_active' => true]);
        $aircraftCsv = implode("\n", [
            'registration_number,operator,aircraft_type,passenger_capacity,crew_capacity,base_location,hourly_price,status',
            'VT-CSV1,New Sky Helicopters,Bell 407,6,2,Delhi,135000,active',
            'VT-CSV1,New Sky Helicopters,Bell 407,5,2,Mumbai,140000,maintenance',
        ]);

        $this->post(route('admin.aircraft.import'), [
            'csv_file' => UploadedFile::fake()->createWithContent('aircraft.csv', $aircraftCsv),
        ])->assertRedirect(route('admin.aircraft.index'))
            ->assertSessionHas('status', 'CSV import complete: 1 added, 1 updated.');

        $this->assertDatabaseHas('aircraft', ['registration_number' => 'VT-CSV1', 'passenger_capacity' => 5, 'base_location' => 'Mumbai', 'status' => 'maintenance']);
        $this->get(route('admin.aircraft.import-sample'))->assertOk();

        // 3. Locations (Helipads & Airports) CSV add + update
        $locationCsv = implode("\n", [
            'name,code,city,state,country,latitude,longitude,location_type,landing_permission_required,landing_approved,is_active',
            'Kedarnath Helipad,KED1,Kedarnath,Uttarakhand,India,30.7346,79.0669,helipad,1,1,1',
            'Delhi IGI Terminal,VIDP-T,New Delhi,Delhi,India,28.5562,77.1000,airport,0,1,1',
        ]);

        $this->post(route('admin.locations.import'), [
            'csv_file' => UploadedFile::fake()->createWithContent('locations.csv', $locationCsv),
        ])->assertRedirect(route('admin.locations.index'))
            ->assertSessionHas('status', 'CSV import complete: 2 added, 0 updated.');

        $this->assertDatabaseHas('locations', ['code' => 'KED1', 'location_type' => LocationType::Helipad->value]);
        $this->assertDatabaseHas('locations', ['code' => 'VIDP-T', 'location_type' => LocationType::Airport->value]);
        $this->get(route('admin.locations.import-sample'))->assertOk();
    }

    public function test_multiple_users_per_operator_with_admin_manager_sales_roles_can_access_operator_portal(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $operator = Operator::factory()->create(['status' => OperatorStatus::Verified]);

        // Add Admin, Manager, and Sales Person users to the same operator
        $this->actingAs($admin)->post(route('admin.operators.users.store', $operator), [
            'name' => 'Op Admin',
            'email' => 'op-admin@heli.in',
            'password' => 'Password123!',
            'operator_role' => OperatorUserRole::Admin->value,
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.operators.users.store', $operator), [
            'name' => 'Op Manager',
            'email' => 'op-manager@heli.in',
            'password' => 'Password123!',
            'operator_role' => OperatorUserRole::Manager->value,
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.operators.users.store', $operator), [
            'name' => 'Op Sales',
            'email' => 'op-sales@heli.in',
            'password' => 'Password123!',
            'operator_role' => OperatorUserRole::SalesPerson->value,
        ])->assertRedirect();

        $this->assertCount(3, $operator->users()->get());
        $manager = User::query()->where('email', 'op-manager@heli.in')->firstOrFail();
        $salesOp = User::query()->where('email', 'op-sales@heli.in')->firstOrFail();
        $this->assertSame(OperatorUserRole::Manager, $manager->operator_role);
        $this->assertSame(OperatorUserRole::SalesPerson, $salesOp->operator_role);

        // Update user type
        $this->actingAs($admin)->patch(route('admin.operators.users.update', [$operator, $salesOp]), [
            'operator_role' => OperatorUserRole::Manager->value,
        ])->assertRedirect();
        $this->assertSame(OperatorUserRole::Manager, $salesOp->fresh()->operator_role);

        // Assign a flight quotation to this operator and verify ALL linked operator users can access the assignment
        $pickup = Location::factory()->create(['name' => 'Origin Airport', 'latitude' => 0, 'longitude' => 0, 'location_type' => 'airport']);
        $dropoff = Location::factory()->create(['name' => 'Dest Airport', 'latitude' => 0, 'longitude' => 1, 'location_type' => 'airport']);
        $service = AviationService::factory()->create();
        $aircraft = Aircraft::factory()->create([
            'operator_id' => $operator->id,
            'hourly_price' => '100000.00',
            'minimum_hours' => '2.00',
            'cruise_speed_kmh' => 200,
            'maximum_passenger_weight_kg' => 500,
            'maximum_baggage_kg' => 50,
            'base_location_id' => $pickup->id,
        ]);
        $aircraft->services()->attach($service);
        DB::table('flight_settings')->insert(['key' => 'company_name', 'value' => 'JSR']);

        $workflow = app(FlightWorkflowService::class);
        $quotation = $workflow->estimate([
            'aviation_service_id' => $service->id,
            'aircraft_type_id' => $aircraft->aircraft_type_id,
            'trip_type' => 'one-way',
            'stops' => [['location_id' => $pickup->id], ['location_id' => $dropoff->id]],
            'departure_date' => now()->addDays(4)->toDateString(),
            'departure_time' => '12:00',
            'passengers' => 4,
            'passenger_weight_kg' => '260',
            'baggage_kg' => '20',
            'customer_name' => 'Multi User Client',
            'email' => 'multi-client@example.com',
            'mobile' => '9876543210',
        ]);
        $workflow->submit($quotation);
        $assignment = $quotation->assignments()->firstOrFail();

        $this->actingAs($manager)->get(route('operator.flights.index'))->assertOk()->assertSee($quotation->reference);
        $this->actingAs($manager)->get($assignment->reviewUrl())->assertOk();
        $this->actingAs($salesOp)->get($assignment->reviewUrl())->assertOk();

        // Admin profile view displays operator users
        $this->actingAs($admin)->get(route('admin.operators.show', $operator))
            ->assertOk()
            ->assertSee('Op Admin')
            ->assertSee('Op Manager');
    }

    public function test_seeded_booking_workflow_templates_cover_all_brokerage_events(): void
    {
        $this->seed(CommunicationTemplateSeeder::class);

        $this->assertCount(7, BookingMailEvent::cases());
        foreach (BookingMailEvent::cases() as $event) {
            $template = CommunicationTemplate::query()->where('key', $event->value)->first();
            $this->assertNotNull($template, 'Missing seeded template for '.$event->value);
            $this->assertTrue($template->is_active);
            $this->assertStringContainsString('<table', $template->body_html);
        }

        $vendorPostPayment = CommunicationTemplate::query()->where('key', BookingMailEvent::BookingPaymentVendor->value)->firstOrFail();
        $this->assertSame('operator', $vendorPostPayment->audience);
        $this->assertStringContainsString('{{confirmation_number}}', $vendorPostPayment->body_html);

        $booking = JsrBooking::factory()->create(['customer_name' => 'Signature Tester']);
        $rendered = app(CommunicationTemplateService::class)->renderSystemEvent(BookingMailEvent::PaymentConfirmedFinal, $booking);
        $mailable = new TemplatedBookingMail($booking, $rendered['subject'], $rendered['body_html']);
        $mailable->assertSeeInHtml('images/logo-transparent.png');
        $mailable->assertSeeInHtml('Thanks &amp; Regards,', false);
        $mailable->assertSeeInHtml('JSR AVIATION Team');
        $mailable->assertSeeInHtml('Customer Support');
    }
}
