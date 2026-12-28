@php
    $siteUrl = rtrim(config('app.url') ?: url('/'), '/');
    $siteHost = preg_replace('#^https?://#i', '', $siteUrl) ?: 'jsraviation.co.in';
    $settings = \Illuminate\Support\Facades\Schema::hasTable('flight_settings')
        ? \Illuminate\Support\Facades\DB::table('flight_settings')->whereIn('key', ['contact_phone', 'contact_email'])->pluck('value', 'key')
        : collect();
    $supportPhone = $settings['contact_phone'] ?? '+91 8595941674';
    $supportWhatsapp = ltrim((string) preg_replace('/[^0-9]/', '', (string) $supportPhone), '0');
    $supportEmail = $settings['contact_email'] ?? 'info@jsraviation.co.in';
    $comm = $communication ?? null;
    $senderEmail = $comm?->from_email;
    $deskEmail = ($senderEmail && $senderEmail !== 'hello@example.com')
        ? $senderEmail
        : ((config('mail.from.address') && config('mail.from.address') !== 'hello@example.com')
            ? config('mail.from.address')
            : 'info@jsraviation.co.in');
    $senderDisplayName = $comm?->mailAccount?->from_name ?: ($comm?->from_name ?: 'JSR AVIATION Team');
    $customSignature = $comm?->mailAccount?->signature_html;
@endphp
<tr>
    <td style="padding:22px 28px 24px;border-top:1px solid #e2e8f0;background:#ffffff;">
        @if(filled($customSignature))
            <div style="margin:0 0 14px;font-size:13.5px;line-height:1.6;color:#334155;">{!! $customSignature !!}</div>
        @else
            <p style="margin:0 0 4px;font-size:13.5px;color:#334155;">Thanks &amp; Regards,</p>
            <p style="margin:0 0 12px;font-size:15px;font-weight:800;color:#133b4d;">{{ $senderDisplayName }}</p>
        @endif
        <table role="presentation" cellpadding="2" cellspacing="0" border="0" style="font-size:12.5px;line-height:1.55;">
            <tr>
                <td style="color:#64748b;padding-right:14px;font-weight:500;">Phone</td>
                <td style="color:#0f172a;font-weight:600;">
                    <a href="https://wa.me/{{ $supportWhatsapp }}" target="_blank" rel="noopener noreferrer" style="color:#0f172a;text-decoration:none;">{{ $supportPhone }}</a>
                </td>
            </tr>
            <tr>
                <td style="color:#64748b;padding-right:14px;font-weight:500;">Email</td>
                <td>
                    <a href="mailto:{{ $deskEmail }}" style="color:#1e40af;font-weight:600;text-decoration:none;">{{ $deskEmail }}</a>
                </td>
            </tr>
            <tr>
                <td style="color:#64748b;padding-right:14px;font-weight:500;">Web</td>
                <td>
                    <a href="{{ $siteUrl }}" target="_blank" style="color:#1e40af;font-weight:600;text-decoration:none;">{{ $siteHost }}</a>
                </td>
            </tr>
            @if(strtolower($supportEmail) !== strtolower($deskEmail) || ! $comm)
                <tr>
                    <td style="color:#64748b;padding-right:14px;font-weight:500;">Customer Support</td>
                    <td>
                        <a href="mailto:{{ $supportEmail }}" style="color:#1e40af;font-weight:600;text-decoration:none;">{{ $supportEmail }}</a>
                    </td>
                </tr>
            @endif
        </table>
    </td>
</tr>
<tr>
    <td style="background:#f8fafc;padding:12px 28px;border-top:1px solid #e2e8f0;font-size:11px;line-height:1.5;color:#64748b;text-align:center;">
        All flights are arranged with DGCA-authorized independent NSOP helicopter operators &middot;
        <a href="{{ $siteUrl }}" target="_blank" style="color:#475569;text-decoration:underline;">Visit {{ $siteHost }}</a>
    </td>
</tr>
