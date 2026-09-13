<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CharterRequest;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CharterRequestFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function payload(): array
    {
        return ['customer' => ['customer_type' => 'individual', 'first_name' => 'Arjun', 'last_name' => 'Mehta', 'email' => 'arjun@example.com', 'phone' => '+919876543210'], 'trip_type' => 'one-way', 'purpose' => 'business', 'adults' => 4, 'children' => 1, 'infants' => 0, 'segments' => [['origin_text' => 'Gurugram', 'destination_text' => 'Jaipur', 'departure_date' => now()->addWeek()->toDateString(), 'preferred_departure_time' => '09:00']]];
    }

    public function test_public_customer_can_submit_a_charter_request(): void
    {
        $this->post(route('charter-request.store'), $this->payload())->assertRedirect(route('charter-request.thank-you'));
        $request = CharterRequest::query()->firstOrFail();
        $this->assertMatchesRegularExpression('/^HCR-\d{4}-000001$/', $request->request_number);
        $this->assertSame(5, $request->total_passengers);
        $this->assertCount(1, $request->segments);
        $this->assertCount(1, $request->statusHistories);
    }

    public function test_homepage_quote_card_carries_journey_details_to_enquiry_form(): void
    {
        $date = now()->addWeek()->toDateString();
        $this->get('/')->assertOk()->assertSee('Your journey.')->assertSee('A helicopter for every mission')
            ->assertSee('name="origin"', false)->assertSee(route('charter-request.create'), false);
        $this->get(route('charter-request.create', [
            'origin' => 'Delhi / Gurugram', 'destination' => 'Jaipur', 'departure_date' => $date, 'passengers' => 4,
        ]))->assertOk()->assertSee('value="Delhi / Gurugram"', false)->assertSee('value="Jaipur"', false)
            ->assertSee('value="'.$date.'"', false)->assertSee('name="adults" min="1" value="4"', false);
        $this->assertDatabaseCount('charter_requests', 0);
    }

    public function test_quote_card_rejects_invalid_prefill_and_escapes_user_input(): void
    {
        $this->getJson(route('charter-request.create', [
            'origin' => ['invalid'], 'departure_date' => now()->subDay()->toDateString(), 'passengers' => 99,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['origin', 'departure_date', 'passengers']);
        $this->get(route('charter-request.create', ['origin' => '<script>alert(1)</script>']))
            ->assertOk()->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_submission_validation_rejects_past_flights(): void
    {
        $payload = $this->payload();
        $payload['segments'][0]['departure_date'] = now()->subDay()->toDateString();
        $this->post(route('charter-request.store'), $payload)->assertSessionHasErrors('segments.0.departure_date');
        $this->assertDatabaseCount('charter_requests', 0);
    }

    public function test_operations_can_view_and_transition_a_request_with_history(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole(UserRole::Operations->value);
        $request = CharterRequest::factory()->create();
        $this->actingAs($user)->get(route('admin.charter-requests.show', $request))->assertOk();
        $this->actingAs($user)->patch(route('admin.charter-requests.status', $request), ['status' => 'reviewing', 'notes' => 'Started review'])->assertRedirect();
        $this->assertDatabaseHas('status_histories', ['statusable_id' => $request->id, 'from_status' => 'new', 'to_status' => 'reviewing', 'changed_by_user_id' => $user->id]);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole(UserRole::Operations->value);
        $request = CharterRequest::factory()->create();
        $this->actingAs($user)->patch(route('admin.charter-requests.status', $request), ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->assertSame('new', $request->fresh()->status->value);
    }
}
