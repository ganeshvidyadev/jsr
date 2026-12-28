<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $communication->subject }}</title>
    <style>
        body { margin: 0; padding: 0; background-color: #f1f5f9; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        .email-content p { margin: 0 0 14px; }
        .email-content p:last-child { margin-bottom: 0; }
        .email-content h1, .email-content h2, .email-content h3 { color: #0f172a; margin: 18px 0 8px; line-height: 1.3; }
        .email-content h2 { font-size: 18px; }
        .email-content h3 { font-size: 15.5px; }
        .email-content ul, .email-content ol { margin: 0 0 14px; padding-left: 22px; }
        .email-content li { margin-bottom: 6px; }
        .email-content a { color: #1e40af; }
        .email-content blockquote, .email-content .jsr-quoted-reply {
            margin: 18px 0 0;
            padding: 10px 14px;
            border-left: 3px solid #cbd5e1;
            color: #475569;
            background: #f8fafc;
            border-radius: 0 6px 6px 0;
            font-size: 13px;
            line-height: 1.55;
        }
        .email-content table { border-collapse: collapse; max-width: 100%; }
        .email-content img { max-width: 100%; height: auto; }
    </style>
</head>
<body style="margin:0;padding:24px 12px;background-color:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:640px;margin:0 auto;background-color:#ffffff;border:1px solid #cbd5e1;border-radius:12px;overflow:hidden;box-shadow:0 2px 6px rgba(15,23,42,0.05);">
        @include('emails.partials.header')
        <tr>
            <td class="email-content" style="padding:28px;font-size:14.5px;line-height:1.65;color:#334155;word-break:break-word;">
                @if(filled($communication->body_html))
                    {!! $communication->body_html !!}
                @else
                    {!! nl2br(e((string) $communication->body_text), false) !!}
                @endif
            </td>
        </tr>
        @include('emails.partials.signature', ['communication' => $communication])
    </table>
</body>
</html>
