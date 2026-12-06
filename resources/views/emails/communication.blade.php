<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f8fafc; color: #0f172a; margin: 0; padding: 30px; }
        .card { max-width: 620px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 32px; }
        .logo { font-size: 18px; font-weight: 800; color: #1e40af; letter-spacing: -0.02em; margin-bottom: 22px; }
        .text { font-size: 14.5px; line-height: 1.65; color: #334155; }
        .footer { font-size: 12px; color: #64748b; margin-top: 28px; border-top: 1px solid #e2e8f0; padding-top: 14px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo">JSR AVIATION</div>
        <div class="text">{!! $communication->body_html !!}</div>
        <div class="footer">
            {{ config('mail.from.name') }} · {{ config('mail.from.address') }}<br>
            Reply to this email to continue the conversation.
        </div>
    </div>
</body>
</html>
