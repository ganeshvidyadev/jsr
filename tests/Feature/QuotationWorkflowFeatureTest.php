<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Aircraft;
use App\Models\AircraftType;
use App\Models\CharterRequest;
use App\Models\Operator;
use App\Models\User;
use App\Services\QuotationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class QuotationWorkflowFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_quote_pricing_is_server_calculated_and_public_view_hides_internal_cost(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole(UserRole::Admin->value);
        $request = CharterRequest::factory()->create(['status' => 'quote-received']);
        $operator = Operator::factory()->create(['company_name' => 'Secret Operator Ltd']);
        $type = AircraftType::query()->create(['name' => 'Twin Engine', 'is_active' => true]);
        $aircraft = Aircraft::factory()->create(['operator_id' => $operator->id, 'aircraft_type_id' => $type->id, 'registration_number' => 'VT-QUOTE']);
        $service = app(QuotationService::class);

        $operatorQuote = $service->recordOperatorQuote(['charter_request_id' => $request->id, 'operator_id' => $operator->id, 'aircraft_id' => $aircraft->id, 'quote_reference' => null, 'valid_until' => now()->addDays(2), 'items' => [['label' => 'Flight cost', 'component_type' => 'flight', 'amount' => 1_000_000], ['label' => 'Landing', 'component_type' => 'landing', 'amount' => 100_000]]], $user);
        $this->assertSame(1_100_000, $operatorQuote->total_operator_cost);

        $customerQuote = $service->createCustomerQuote(['charter_request_id' => $request->id, 'operator_quote_ids' => [$operatorQuote->id], 'brokerage_method' => 'percentage', 'brokerage_value' => 1000, 'service_fee' => 50_000, 'tax_basis_points' => 0, 'valid_until' => now()->addDay()], $user);
        $this->assertSame(1_260_000, $customerQuote->options->first()->total_amount);

        $url = URL::temporarySignedRoute('customer-quotes.public', now()->addHour(), ['customerQuote' => $customerQuote]);
        $this->get($url)->assertOk()->assertSee('12,600.00')->assertDontSee('Secret Operator Ltd')->assertDontSee('11,000.00');
        $this->get(route('customer-quotes.public', $customerQuote))->assertForbidden();
    }
}
