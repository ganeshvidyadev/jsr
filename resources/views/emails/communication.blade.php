<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0;padding:24px 12px;background-color:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:640px;margin:0 auto;background-color:#ffffff;border:1px solid #cbd5e1;border-radius:12px;overflow:hidden;">
        @include('emails.partials.header')
        <tr>
            <td style="padding:28px;font-size:14.5px;line-height:1.65;color:#334155;">
                {!! $communication->body_html !!}
            </td>
        </tr>
        @include('emails.partials.signature')
    </table>
</body>
</html>
