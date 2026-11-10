<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OtpLoginController extends Controller
{
    public function __construct(
        private readonly OtpService $otpService
    ) {}

    public function showRequestForm(): View
    {
        return view('auth.otp-request');
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $this->otpService->generate($validated['email']);

        $request->session()->put('otp_email', $validated['email']);

        return redirect()->route('login.otp.verify')
            ->with('status', 'A 6-digit One-Time Password (OTP) has been sent to your email.');
    }

    public function showVerifyForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('otp_email');

        if (! $email) {
            return redirect()->route('login.otp');
        }

        return view('auth.otp-verify', ['email' => $email]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $user = $this->otpService->verify($validated['email'], $validated['otp']);

        if (! $user) {
            return back()->withInput()->withErrors([
                'otp' => 'The entered OTP is invalid or has expired. Please check your email or request a new OTP.',
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $request->session()->forget('otp_email');

        if ($user->isCustomer()) {
            return redirect()->intended(route('customer.orders.index'));
        }

        if ($user->isVendor()) {
            return redirect()->intended(route('operator.flights.index'));
        }

        return redirect()->intended(route('dashboard'));
    }
}
