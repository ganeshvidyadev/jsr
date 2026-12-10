<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Sign in | Operations Portal · JSR Aviation</title>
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
            width: min(440px, 100%);
            padding: 40px;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            background: #ffffff;
            box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.08);
        }
        .brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #1e40af;
            background: #eff6ff;
            padding: 6px 12px;
            border-radius: 9999px;
            margin-bottom: 18px;
        }
        h1 {
            font-size: 24px;
            font-weight: 700;
            letter-spacing: -0.03em;
            margin: 0 0 8px;
            color: #0f172a;
        }
        p.subtitle {
            color: #64748b;
            font-size: 13.5px;
            line-height: 1.5;
            margin: 0 0 28px;
        }
        label {
            display: block;
            margin: 16px 0 6px;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
        }
        input[type="email"], input[type="password"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            background: #ffffff;
            color: #0f172a;
            font-size: 14px;
            transition: all 0.15s ease;
        }
        input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }
        .remember-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 16px;
            font-size: 13px;
            color: #475569;
        }
        .remember-row input {
            accent-color: #1e40af;
        }
        button.submit-btn {
            width: 100%;
            margin-top: 24px;
            padding: 12px 20px;
            border: 0;
            border-radius: 9px;
            background: #1e40af;
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease;
            box-shadow: 0 2px 4px rgba(30, 64, 175, 0.2);
        }
        button.submit-btn:hover {
            background: #1e3a8a;
        }
        .error-msg {
            color: #dc2626;
            font-size: 12px;
            margin-top: 6px;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            font-size: 12.5px;
            color: #64748b;
            text-decoration: none;
        }
        .back-link:hover {
            color: #1e40af;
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
            <span>✈</span> JSR Aviation Operations
        </div>
        <h1>Operations sign in</h1>
        <p class="subtitle">Access the operations command center to manage charter enquiries, operator quotes, bookings, and flight clearance.</p>

        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div>
                <label for="email">Work Email Address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus placeholder="name@jsraviation.com">
                @error('email')
                    <div class="error-msg">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required placeholder="••••••••••••">
                @error('password')
                    <div class="error-msg">{{ $message }}</div>
                @enderror
            </div>

            <div class="remember-row">
                <input id="remember" name="remember" type="checkbox" value="1">
                <label for="remember" style="margin: 0; font-weight: 400; cursor: pointer;">Keep me signed in</label>
            </div>

            <button type="submit" class="submit-btn">Sign in to Operations</button>
        </form>

        <div style="text-align: center; margin-top: 16px;">
            <a class="back-link" style="color: #1e40af; font-weight: 600; margin-top: 0;" href="{{ route('login.otp') }}">✉ Sign in with Email OTP instead</a>
        </div>

        <a class="back-link" href="{{ url('/') }}">← Return to JSR Aviation Homepage</a>
    </div>
</body>
</html>
