<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Enter Verification Code | JSR Aviation</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: linear-gradient(135deg, #f0f7ff 0%, #ffffff 50%, #f8fafc 100%);
            color: #0f172a;
            font-family: Inter, system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .login-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.08);
            width: 100%;
            max-width: 440px;
            padding: 40px 32px;
        }
        .brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #1e40af;
            background: #eff6ff;
            padding: 6px 12px;
            border-radius: 9999px;
            margin-bottom: 20px;
        }
        h1 {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.03em;
            color: #0f172a;
            margin: 0 0 8px;
        }
        .subtitle {
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
            margin: 0 0 24px;
        }
        .otp-input-container {
            margin: 20px 0;
        }
        input[type="text"].otp-input {
            width: 100%;
            padding: 14px;
            border: 2px solid #cbd5e1;
            border-radius: 10px;
            font-size: 28px;
            font-weight: 800;
            text-align: center;
            letter-spacing: 0.35em;
            font-family: monospace;
            color: #1e40af;
            background: #f8fafc;
        }
        input[type="text"].otp-input:focus {
            outline: none;
            border-color: #1e40af;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.15);
        }
        .error-msg {
            color: #dc2626;
            font-size: 13px;
            margin-top: 8px;
            text-align: center;
        }
        .submit-btn {
            width: 100%;
            padding: 14px 20px;
            background: #1e40af;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 20px;
            transition: background .15s;
        }
        .submit-btn:hover {
            background: #1d4ed8;
        }
        .resend-box {
            text-align: center;
            margin-top: 20px;
            font-size: 13px;
            color: #64748b;
        }
        .resend-box a {
            color: #1e40af;
            font-weight: 600;
            text-decoration: none;
        }
        .resend-box a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div style="text-align: center; margin-bottom: 18px;">
            <img src="{{ asset('images/logo-transparent.png') }}" alt="JSR Aviation Logo" style="height: 52px; width: auto; max-width: 150px; object-fit: contain;">
        </div>
        <div class="brand-badge">
            <span>🔒</span> Verification Code
        </div>
        <h1>Enter 6-Digit OTP</h1>
        <p class="subtitle">
            We sent a verification code to <strong>{{ $email }}</strong>.<br>Enter the code below to complete sign-in.
        </p>

        @if(session('status'))
            <div style="background: #eff6ff; border-left: 4px solid #3b82f6; padding: 12px; font-size: 13px; color: #1e40af; border-radius: 0 6px 6px 0; margin-bottom: 20px;">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.otp.verify.submit') }}">
            @csrf
            <input type="hidden" name="email" value="{{ $email }}">

            <div class="otp-input-container">
                <input class="otp-input" id="otp" name="otp" type="text" maxlength="6" pattern="[0-9]{6}" required autofocus placeholder="••••••" autocomplete="one-time-code">
                @error('otp')
                    <div class="error-msg">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="submit-btn">Verify & Sign In →</button>
        </form>

        <div class="resend-box">
            Didn't receive the code? 
            <form method="POST" action="{{ route('login.otp.send') }}" style="display: inline;">
                @csrf
                <input type="hidden" name="email" value="{{ $email }}">
                <button type="submit" style="background: none; border: none; color: #1e40af; font-weight: 600; cursor: pointer; padding: 0; font-size: 13px;">Resend OTP</button>
            </form>
            <br>
            <a href="{{ route('login.otp') }}" style="display: inline-block; margin-top: 10px;">Use a different email address</a>
        </div>
    </div>
</body>
</html>
