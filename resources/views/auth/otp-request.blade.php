<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Email OTP Sign In | JSR Aviation</title>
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
            margin: 0 0 28px;
        }
        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }
        input[type="email"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14.5px;
            color: #0f172a;
            background: #ffffff;
            transition: border-color .15s, box-shadow .15s;
        }
        input[type="email"]:focus {
            outline: none;
            border-color: #1e40af;
            box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.15);
        }
        .error-msg {
            color: #dc2626;
            font-size: 12px;
            margin-top: 6px;
        }
        .submit-btn {
            width: 100%;
            padding: 12px 20px;
            background: #1e40af;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 22px;
            transition: background .15s;
        }
        .submit-btn:hover {
            background: #1d4ed8;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 24px;
            font-size: 13px;
            color: #64748b;
            text-decoration: none;
        }
        .back-link:hover {
            color: #1e40af;
            text-decoration: underline;
        }
        .divider {
            text-align: center;
            margin: 20px 0 10px;
            font-size: 12px;
            color: #94a3b8;
            position: relative;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div style="text-align: center; margin-bottom: 18px;">
            <img src="{{ asset('images/logo-transparent.png') }}" alt="JSR Aviation Logo" style="height: 52px; width: auto; max-width: 150px; object-fit: contain;">
        </div>
        <div class="brand-badge">
            <span>✉</span> Passwordless Access
        </div>
        <h1>Sign in with Email OTP</h1>
        <p class="subtitle">Enter your registered email address. We will send you a 6-digit secure code to sign in and view your flight requests and invoices.</p>

        @if(session('status'))
            <div style="background: #eff6ff; border-left: 4px solid #3b82f6; padding: 12px; font-size: 13px; color: #1e40af; border-radius: 0 6px 6px 0; margin-bottom: 20px;">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.otp.send') }}">
            @csrf
            <div>
                <label for="email">Email Address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus placeholder="name@example.com">
                @error('email')
                    <div class="error-msg">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="submit-btn">Send 6-Digit Code →</button>
        </form>

        <div class="divider">— or —</div>

        <a class="back-link" href="{{ route('login') }}">Sign in with Staff Password</a>
        <a class="back-link" style="margin-top: 10px;" href="{{ url('/') }}">← Return to JSR Aviation Homepage</a>
    </div>
</body>
</html>
