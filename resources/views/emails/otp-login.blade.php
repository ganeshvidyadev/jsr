<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f8fafc; color: #0f172a; margin: 0; padding: 30px; }
        .card { max-width: 540px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 36px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); }
        .logo { font-size: 20px; font-weight: 800; color: #1e40af; letter-spacing: -0.02em; margin-bottom: 24px; }
        .otp-box { background: #f0f7ff; border: 2px dashed #93c5fd; border-radius: 8px; padding: 20px; text-align: center; margin: 28px 0; }
        .otp-code { font-size: 34px; font-weight: 800; letter-spacing: 0.25em; color: #1e40af; font-family: monospace; }
        .text { font-size: 14.5px; line-height: 1.6; color: #334155; }
        .footer { font-size: 12px; color: #64748b; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px; text-align: center; }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo">JSR AVIATION</div>
        <h2 style="margin: 0 0 12px; font-size: 20px;">Your Secure Sign-In Code</h2>
        <p class="text">Hello,</p>
        <p class="text">Use the One-Time Password (OTP) below to sign in to your JSR Aviation customer account and access your flight requests, bookings, and invoices.</p>
        
        <div class="otp-box">
            <div class="otp-code">{{ $otp }}</div>
            <div style="font-size: 12px; color: #64748b; margin-top: 8px;">Valid for 15 minutes</div>
        </div>

        <p class="text" style="font-size: 13px; color: #64748b;">If you did not request this OTP, you can safely ignore this email.</p>

        <div class="footer">
            © {{ date('Y') }} JSR Aviation Private Charter Network.<br>
            All charter arrangements operated by DGCA-approved independent NSOP carriers.
        </div>
    </div>
</body>
</html>
