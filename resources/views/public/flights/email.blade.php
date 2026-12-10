<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0;padding:24px 12px;background-color:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#14243a;line-height:1.6;">
    @php($revision = $quotation->approvedRevision ?? $quotation->revisions->first())
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:650px;margin:0 auto;background:#ffffff;border:1px solid #cbd5e1;border-radius:12px;overflow:hidden;">
        @include('emails.partials.header')
        <tr>
            <td style="padding:28px;">
                <h1 style="margin:0 0 14px;font-size:20px;color:#0f172a;">{{ $delivery->subject }}</h1>

                @if(! empty($templateBodyHtml))
                    <div style="margin-bottom:20px;">{!! $templateBodyHtml !!}</div>
                @endif

                <div style="padding:14px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;margin-bottom:18px;font-size:13.5px;color:#334155;">
                    <p style="margin:0 0 8px;">{{ $delivery->message }}</p>
                    <p style="margin:0 0 4px;"><strong>Reference: {{ $quotation->reference }}</strong></p>
                    <p style="margin:0 0 4px;">{{ $quotation->service->name }} · {{ $quotation->routeLabel() }}</p>
                    <p style="margin:0 0 4px;">Departure: {{ $quotation->departure_at->format('d M Y H:i') }} {{ config('app.timezone') }} · {{ $quotation->passengers }} passengers · {{ $quotation->baggage_kg }} kg baggage</p>
                    @if($revision)
                        <p style="margin:0;">{{ $revision->snapshot['helicopter'] }} · {{ $revision->air_distance_km }} km total air distance · {{ $revision->flight_hours }} flying hours</p>
                    @endif
                    @if($delivery->audience === 'operator')
                        <p style="margin:8px 0 0;">
                            @foreach($quotation->stopList() as $index => $stop)
                                Stop {{ $index + 1 }} ({{ $stop['name'] }}): {{ $stop['latitude'] }}, {{ $stop['longitude'] }}<br>
                            @endforeach
                            Combined passenger weight: {{ $quotation->passenger_weight_kg }} kg
                        </p>
                    @endif
                </div>

                @if($revision)
                    <table role="presentation" width="100%" cellpadding="8" cellspacing="0" border="0" style="border:1px solid #e2e8f0;border-collapse:collapse;font-size:13.5px;margin-bottom:16px;">
                        <thead>
                            <tr style="background:#f8fafc;">
                                <th align="left" style="border-bottom:1px solid #cbd5e1;color:#475569;">Charge Breakdown</th>
                                <th align="right" style="border-bottom:1px solid #cbd5e1;color:#475569;">{{ $revision->currency }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($revision->charges() as $charge)
                                <tr>
                                    <td style="border-bottom:1px solid #f1f5f9;">{{ $charge->label }}</td>
                                    <td align="right" style="border-bottom:1px solid #f1f5f9;">{{ number_format($charge->amount, 2) }}</td>
                                </tr>
                            @endforeach
                            <tr style="background:#ecfdf5;">
                                <td style="font-weight:800;color:#065f46;">Total Payable</td>
                                <td align="right" style="font-weight:800;color:#065f46;">{{ $revision->currency }} {{ number_format($revision->total, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                @endif

                @if($revision?->valid_until)
                    <p style="font-size:13px;color:#475569;">Valid until {{ $revision->valid_until->format('d M Y H:i') }} {{ config('app.timezone') }}. The secure review page shows all changes from the original estimate.</p>
                @endif
                @if($revision?->permission_required)
                    <p style="font-size:13px;color:#475569;">Site inspection and operator / authority landing approvals are required. This quotation does not confirm landing suitability.</p>
                @endif
                @if($revision?->permission_cost_unknown)
                    <p style="font-size:13px;color:#92400e;"><strong>{{ \App\Services\FlightEstimateService::PERMISSION_EXCLUDED_NOTE }}</strong> Permission and landing expenses are subject to actual approval and site requirements.</p>
                @endif

                <p style="margin:18px 0;">
                    <a href="{{ $link }}" style="display:inline-block;padding:11px 22px;background:#1e40af;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:700;font-size:14px;">Securely review request, status and available documents</a>
                </p>

                @if($quotation->booking_number && $delivery->audience === 'customer')
                    <div style="padding:14px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;margin-top:16px;">
                        <p style="margin:0 0 8px;font-weight:700;">Booking {{ $quotation->booking_number }} · {{ $quotation->status->label() }}</p>
                        @foreach(['receipt'=>'Payment receipt','invoice'=>'Invoice'] as $kind=>$label)
                            <p style="margin:4px 0;"><a href="{{ URL::temporarySignedRoute('flights.document', now()->addDays(7), ['quotation'=>$quotation,'kind'=>$kind]) }}">{{ $label }} (PDF)</a></p>
                        @endforeach
                        @if($quotation->status->value === 'BOOKING_CONFIRMED')
                            <p style="margin:4px 0;"><a href="{{ URL::temporarySignedRoute('flights.document', now()->addDays(7), ['quotation'=>$quotation,'kind'=>'package']) }}">Final booking package, policies and pickup / drop-off instructions (PDF)</a></p>
                        @endif
                    </div>
                @endif
            </td>
        </tr>
        @include('emails.partials.signature')
        <tr>
            <td style="background:#f8fafc;padding:12px 28px;border-top:1px solid #e2e8f0;font-size:11.5px;color:#64748b;">
                <p style="margin:0 0 4px;">{{ \App\Services\FlightEstimateService::DISCLAIMER }}</p>
                <p style="margin:0;">Booking is not confirmed until payment succeeds and the operator receives and confirms the final booking request. Keep this time-limited link private.</p>
            </td>
        </tr>
    </table>
</body>
</html>
