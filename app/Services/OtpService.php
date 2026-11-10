<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Mail\OtpLoginMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class OtpService
{
    /**
     * Generate a new 6-digit OTP for the given email address, store it, and dispatch the email.
     */
    public function generate(string $email): string
    {
        $email = mb_strtolower(trim($email));

        // Invalidate any prior active OTPs for this email
        EmailOtp::query()
            ->where('email', $email)
            ->whereNull('used_at')
            ->delete();

        $otp = (string) random_int(100000, 999999);

        EmailOtp::query()->create([
            'email' => $email,
            'otp' => $otp,
            'expires_at' => now()->addMinutes(15),
        ]);

        try {
            Mail::to($email)->send(new OtpLoginMail($otp, $email));
        } catch (\Throwable $e) {
            Log::warning("Failed to send OTP email to {$email}: ".$e->getMessage());
        }

        return $otp;
    }

    /**
     * Verify the supplied OTP for the email.
     * Returns the authenticated/created User instance on success, or null on failure.
     */
    public function verify(string $email, string $otp): ?User
    {
        $email = mb_strtolower(trim($email));
        $otp = trim($otp);

        $record = EmailOtp::query()
            ->where('email', $email)
            ->where('otp', $otp)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (! $record) {
            return null;
        }

        $record->update(['used_at' => now()]);

        // Find or auto-create User for this verified email
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $nameFromEmail = Str::title(explode('@', $email)[0]);
            $user = User::query()->create([
                'name' => $nameFromEmail,
                'email' => $email,
                'password' => bcrypt(Str::random(32)),
            ]);
            $user->assignRole(UserRole::Customer->value);
        }

        return $user;
    }
}
