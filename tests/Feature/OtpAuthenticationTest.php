<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\OtpService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OtpAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_otp_request_screen_is_accessible(): void
    {
        $response = $this->get(route('login.otp'));
        $response->assertOk()
            ->assertSee('Sign in with Email OTP')
            ->assertSee('JSR Aviation');
    }

    public function test_sending_otp_generates_otp_record_and_redirects(): void
    {
        Mail::fake();

        $response = $this->post(route('login.otp.send'), [
            'email' => 'client@jsraviation.com',
        ]);

        $response->assertRedirect(route('login.otp.verify'))
            ->assertSessionHas('otp_email', 'client@jsraviation.com');

        $this->assertDatabaseHas('email_otps', [
            'email' => 'client@jsraviation.com',
        ]);
    }

    public function test_valid_otp_authenticates_user_and_auto_assigns_customer_role(): void
    {
        $otp = app(OtpService::class)->generate('newclient@example.com');

        $this->withSession(['otp_email' => 'newclient@example.com'])
            ->post(route('login.otp.verify.submit'), [
                'email' => 'newclient@example.com',
                'otp' => $otp,
            ])
            ->assertRedirect(route('customer.orders.index'));

        $this->assertAuthenticated();

        $user = User::where('email', 'newclient@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('customer'));
    }

    public function test_invalid_otp_is_rejected(): void
    {
        app(OtpService::class)->generate('user@example.com');

        $response = $this->withSession(['otp_email' => 'user@example.com'])
            ->post(route('login.otp.verify.submit'), [
                'email' => 'user@example.com',
                'otp' => '999999',
            ]);

        $response->assertSessionHasErrors('otp');
        $this->assertGuest();
    }
}
