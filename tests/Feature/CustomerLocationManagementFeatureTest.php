<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Aircraft;
use App\Models\AircraftType;
use App\Models\CharterRequest;
use App\Models\CharterRequestSegment;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Operator;
use App\Models\User;
use App\Services\BookingService;
use App\Services\QuotationService;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerLocationManagementFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, MasterDataSeeder::class]);
    }

    private function staff(UserRole $role = UserRole::Operations): User
    {
        $user = User::factory()->create();
        $user->assignRole($role->value);

        return $user;
    }

    /** @return array{customer_type: string, first_name: string, phone: string, country: string} */
    private function customerPayload(): array
    {
        return ['customer_type' => 'individual', 'first_name' => 'Ananya', 'phone' => '+919876543210', 'country' => 'India'];
    }

    /** @return array{name: string, code: string, city: string, country: string, location_type: string, latitude: float, longitude: float, is_active: int, landing_permission_required: int} */
    private function locationPayload(): array
    {
        return ['name' => 'Pune Private Helipad', 'code' => 'PUN-PRIVATE', 'city' => 'Pune', 'country' => 'India', 'location_type' => 'private-landing-site', 'latitude' => 18.5204, 'longitude' => 73.8567, 'is_active' => 1, 'landing_permission_required' => 1];
    }

    public function test_sales_can_create_edit_search_and_view_customers(): void
    {
        $sales = $this->staff(UserRole::Sales);
        $this->actingAs($sales)->get(route('admin.customers.create'))->assertOk()->assertSee('Save customer');
        $this->post(route('admin.customers.store'), [...$this->customerPayload(), 'assigned_sales_user_id' => $sales->id, 'customer_number' => 'FORGED'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $customer = Customer::query()->firstOrFail();
        $this->assertMatchesRegularExpression('/^CUS-\d{4}-\d{6}$/', $customer->customer_number);
        $this->assertSame($sales->id, $customer->assigned_sales_user_id);
        $this->get(route('admin.customers.edit', $customer))->assertOk()->assertSee('Ananya');
        $this->put(route('admin.customers.update', $customer), [...$this->customerPayload(), 'company' => 'Rotor Events', 'notes' => '<script>alert(1)</script>', 'assigned_sales_user_id' => null])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.customers.show', $customer));
        $this->assertNull($customer->fresh()->assigned_sales_user_id);
        $this->get(route('admin.customers.show', $customer))->assertOk()->assertSee('Rotor Events')->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $other = Customer::factory()->create(['first_name' => 'UnrelatedCustomer']);
        $this->get(route('admin.customers.index', ['search' => 'Rotor Events', 'type' => 'individual']))->assertOk()->assertSee('Ananya')->assertDontSee($other->first_name);
    }

    public function test_customer_validation_rejects_invalid_type_contact_and_assignee(): void
    {
        $this->actingAs($this->staff());
        $outsider = User::factory()->create();
        $this->post(route('admin.customers.store'), [...$this->customerPayload(), 'customer_type' => 'invalid', 'email' => 'invalid', 'assigned_sales_user_id' => $outsider->id])
            ->assertSessionHasErrors(['customer_type', 'email', 'assigned_sales_user_id']);
        $this->assertDatabaseCount('customers', 0);
        $this->post(route('admin.customers.store'), [...$this->customerPayload(), 'phone' => '', 'assigned_sales_user_id' => 999999])
            ->assertSessionHasErrors(['phone', 'assigned_sales_user_id']);
    }

    public function test_operations_can_manage_locations_and_filter_inactive_records(): void
    {
        $this->actingAs($this->staff());
        $this->get(route('admin.locations.create'))->assertOk()->assertSee('Save location');
        $this->post(route('admin.locations.store'), $this->locationPayload())->assertSessionHasNoErrors()->assertRedirect();
        $location = Location::query()->where('code', 'PUN-PRIVATE')->firstOrFail();
        $this->assertTrue($location->landing_permission_required);
        $this->get(route('admin.locations.show', $location))->assertOk()->assertSee('Pune Private Helipad');
        $this->get(route('admin.locations.edit', $location))->assertOk();
        $this->put(route('admin.locations.update', $location), [...$this->locationPayload(), 'is_active' => 0, 'landing_permission_required' => 0])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.locations.show', $location));
        $this->assertFalse($location->fresh()->is_active);
        $this->assertFalse($location->fresh()->landing_permission_required);
        $this->get(route('admin.locations.index', ['active' => '0', 'search' => 'PUN-PRIVATE']))->assertOk()->assertSee('Pune Private Helipad');
        $this->get(route('admin.locations.index', ['active' => '1', 'search' => 'PUN-PRIVATE']))->assertOk()->assertDontSee('Pune Private Helipad');
    }

    public function test_location_validation_rejects_duplicate_codes_and_invalid_coordinates(): void
    {
        $this->actingAs($this->staff());
        Location::factory()->create(['code' => 'PUN-PRIVATE']);
        $this->post(route('admin.locations.store'), [...$this->locationPayload(), 'latitude' => 91, 'longitude' => -181, 'location_type' => 'invalid'])
            ->assertSessionHasErrors(['code', 'latitude', 'longitude', 'location_type']);
        $this->post(route('admin.locations.store'), [...$this->locationPayload(), 'code' => 'NEW', 'longitude' => null])
            ->assertSessionHasErrors(['longitude']);
        $this->post(route('admin.locations.store'), [...$this->locationPayload(), 'code' => 'NEW', 'is_active' => 'yes'])
            ->assertSessionHasErrors(['is_active']);
    }

    public function test_customer_and_location_archiving_preserves_existing_enquiries(): void
    {
        $this->actingAs($this->staff());
        $customer = Customer::factory()->create();
        $location = Location::factory()->create();
        $enquiry = CharterRequest::factory()->create(['customer_id' => $customer->id]);
        $segment = CharterRequestSegment::factory()->create(['charter_request_id' => $enquiry->id, 'origin_location_id' => $location->id, 'destination_location_id' => $location->id]);
        $this->delete(route('admin.customers.destroy', $customer))->assertRedirect(route('admin.customers.index'));
        $this->delete(route('admin.locations.destroy', $location))->assertRedirect(route('admin.locations.index'));
        $this->assertSoftDeleted($customer);
        $this->assertSoftDeleted($location);
        $this->assertSame($customer->id, $enquiry->fresh()->customer->id);
        $this->assertSame($location->id, $segment->fresh()->originLocation->id);
        $this->assertSame($location->id, $segment->fresh()->destinationLocation->id);
        $this->get(route('admin.charter-requests.show', $enquiry))->assertOk()->assertSee($customer->first_name);
        $this->get(route('admin.customers.show', $customer))->assertNotFound();
        $this->get(route('admin.locations.show', $location))->assertNotFound();
    }

    public function test_users_without_permissions_cannot_access_any_management_action(): void
    {
        $customer = Customer::factory()->create();
        $location = Location::factory()->create();
        foreach ([UserRole::Customer, UserRole::Operator, UserRole::Accounts] as $role) {
            $this->actingAs($this->staff($role));
            foreach (['customers' => $customer, 'locations' => $location] as $module => $model) {
                $this->get(route("admin.{$module}.index"))->assertForbidden();
                $this->get(route("admin.{$module}.create"))->assertForbidden();
                $this->get(route("admin.{$module}.show", $model))->assertForbidden();
                $this->get(route("admin.{$module}.edit", $model))->assertForbidden();
                $this->post(route("admin.{$module}.store"), [])->assertForbidden();
                $this->put(route("admin.{$module}.update", $model), [])->assertForbidden();
                $this->delete(route("admin.{$module}.destroy", $model))->assertForbidden();
            }
        }
        $this->actingAs($this->staff(UserRole::Sales))->get(route('admin.locations.index'))->assertForbidden();
        $this->assertNotSoftDeleted($customer);
        $this->assertNotSoftDeleted($location);
    }

    public function test_guest_management_requests_require_login(): void
    {
        $this->get(route('admin.customers.index'))->assertRedirect(route('login'));
        $this->get(route('admin.locations.index'))->assertRedirect(route('login'));
        $this->post(route('admin.customers.store'), $this->customerPayload())->assertRedirect(route('login'));
        $this->post(route('admin.locations.store'), $this->locationPayload())->assertRedirect(route('login'));
    }

    public function test_customer_profile_scopes_history_and_hides_unauthorized_financial_records(): void
    {
        $admin = $this->staff(UserRole::Admin);
        $enquiry = CharterRequest::factory()->create();
        $unrelated = CharterRequest::factory()->create(['request_number' => 'HCR-UNRELATED']);
        $operator = Operator::factory()->create();
        $aircraft = Aircraft::factory()->create(['operator_id' => $operator->id, 'aircraft_type_id' => AircraftType::query()->firstOrFail()->id]);
        $quotes = app(QuotationService::class);
        $operatorQuote = $quotes->recordOperatorQuote(['charter_request_id' => $enquiry->id, 'operator_id' => $operator->id, 'aircraft_id' => $aircraft->id, 'quote_reference' => null, 'items' => [['label' => 'Flight', 'component_type' => 'flight', 'amount' => 100000]]], $admin);
        $quote = $quotes->createCustomerQuote(['charter_request_id' => $enquiry->id, 'operator_quote_ids' => [$operatorQuote->id], 'brokerage_method' => 'percentage', 'brokerage_value' => 1000, 'valid_until' => now()->addDay()], $admin);
        $option = $quotes->accept($quote, $quote->options->first());
        $bookings = app(BookingService::class);
        $booking = $bookings->createFromAcceptedOption($option);
        $payment = $bookings->recordPayment($booking, ['amount' => 10000, 'method' => 'bank-transfer'], $admin);

        $this->actingAs($admin)->get(route('admin.customers.show', $enquiry->customer))
            ->assertOk()->assertSee($enquiry->request_number)->assertSee($quote->quote_number)->assertSee($booking->booking_number)->assertSee($payment->payment_reference)->assertDontSee($unrelated->request_number);
        $this->actingAs($this->staff(UserRole::Sales))->get(route('admin.customers.show', $enquiry->customer))
            ->assertOk()->assertSee($quote->quote_number)->assertDontSee($booking->booking_number)->assertDontSee($payment->payment_reference);
        $limited = User::factory()->create();
        $limited->givePermissionTo(Permission::ManageCustomers->value);
        $this->actingAs($limited)->get(route('admin.customers.show', $enquiry->customer))
            ->assertOk()->assertDontSee($enquiry->request_number)->assertDontSee($quote->quote_number)->assertDontSee($payment->payment_reference);
    }
}
