@php
    $siteUrl = rtrim(config('app.url') ?: url('/'), '/');
    $siteHost = preg_replace('#^https?://#i', '', $siteUrl) ?: 'jsraviation.co.in';
@endphp
<tr>
    <td style="background:#133b4d;padding:18px 28px;border-bottom:3px solid #b79251;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr>
                <td valign="middle">
                    <a href="{{ $siteUrl }}" target="_blank" style="text-decoration:none;display:inline-block;">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td valign="middle" style="padding-right:10px;">
                                    <img src="{{ asset('images/logo-transparent.png') }}" alt="JSR Aviation" height="40" style="height:40px;width:auto;max-width:140px;display:block;border:0;outline:none;">
                                </td>
                                <td valign="middle">
                                    <div style="font-size:17px;font-weight:800;color:#ffffff;letter-spacing:0.05em;line-height:1.1;">JSR AVIATION</div>
                                    <div style="font-size:10px;font-weight:600;color:#fbbf24;letter-spacing:0.08em;text-transform:uppercase;margin-top:2px;">Private Helicopter Network</div>
                                </td>
                            </tr>
                        </table>
                    </a>
                </td>
                <td align="right" valign="middle">
                    <a href="{{ $siteUrl }}" target="_blank" style="display:inline-block;padding:6px 12px;border:1px solid rgba(251,191,36,0.45);border-radius:6px;font-size:12px;font-weight:600;color:#fde68a;text-decoration:none;">
                        {{ $siteHost }} &rarr;
                    </a>
                </td>
            </tr>
        </table>
    </td>
</tr>
