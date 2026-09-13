@extends('public.flights.layout')
@section('title', 'Operator review '.$quotation->reference)
@section('content')
<p class="eyebrow">Operator portal · {{ $assignment->operator->company_name }}</p><h1>Review {{ $quotation->reference }}</h1>
<p><span class="badge">{{ $quotation->status->value }}</span> · Assignment {{ $assignment->status }}</p>
<p>{{ $quotation->passengers }} passengers · {{ $quotation->passenger_weight_kg }} kg passenger weight · {{ $quotation->baggage_kg }} kg baggage</p>
<p class="small">Pickup coordinates: {{ $quotation->pickup['latitude'] }}, {{ $quotation->pickup['longitude'] }} · Drop-off coordinates: {{ $quotation->dropoff['latitude'] }}, {{ $quotation->dropoff['longitude'] }}</p>
<section class="card">@include('public.flights.breakdown')</section>
@if(in_array($quotation->status->value, ['OPERATOR_APPROVAL_PENDING','CUSTOMER_APPROVAL_PENDING']) && in_array($assignment->status, ['pending','approved']))
<section class="card"><h2>Final quotation</h2><p class="muted">Confirm availability and enter your complete final charges in {{ $quotation->currency }}. Each submission is preserved as a new revision.</p>
<form method="POST" enctype="multipart/form-data" action="{{ URL::temporarySignedRoute('operator.flights.review', $assignment->expires_at, ['assignment' => $assignment]) }}">@csrf
<div class="grid">
<div><label for="decision">Decision</label><select id="decision" name="decision"><option value="approve">Approve final quotation</option>@if($assignment->status === 'pending')<option value="reject">Reject request</option>@endif</select></div>
<div><label for="aircraft_id">Assign helicopter</label><select id="aircraft_id" name="aircraft_id">@foreach($aircraft as $item)<option value="{{ $item->id }}" @selected(old('aircraft_id', $revision->aircraft_id) == $item->id)>{{ $item->type->name }} · {{ $item->registration_number }}</option>@endforeach</select></div>
@foreach(['hourly_price' => 'Hourly price (INR)', 'flight_hours' => 'Total journey flying hours', 'ferry_hours' => 'Positioning flying hours'] as $key => $label)<div><label for="{{ $key }}">{{ $label }}</label><input id="{{ $key }}" name="{{ $key }}" type="number" min="0" step="{{ $key === 'hourly_price' ? '0.01' : '0.0001' }}" value="{{ old($key, $revision->{$key}) }}"></div>@endforeach
<div><label for="valid_until">Quotation valid until</label><input type="datetime-local" name="valid_until" id="valid_until" value="{{ old('valid_until') }}"></div>
@foreach($revision->charges() as $charge)@continue($charge->code === 'flying')<div><label for="charge-{{ $charge->code }}">{{ $charge->label }} ({{ $quotation->currency }})</label><input id="charge-{{ $charge->code }}" name="charges[{{ $charge->code }}]" type="number" min="0" step="0.01" value="{{ old('charges.'.$charge->code, $charge->amount) }}"></div>@endforeach
<div class="wide"><label for="notes">Operator notes / rejection reason</label><textarea id="notes" name="notes">{{ old('notes') }}</textarea></div>
<div><label for="documents">Supporting documents (PDF, JPG, PNG; 10 MB each)</label><input type="file" id="documents" name="documents[]" multiple accept=".pdf,.jpg,.jpeg,.png"></div>
<div><label><input type="checkbox" name="availability_confirmed" value="1" @checked(old('availability_confirmed'))> I confirm helicopter availability for this journey.</label></div>
</div><p class="small muted">Billable flying hours apply the aircraft minimum. Add the complete ferry charge above; ferry hours are shown separately. Non-airport suitability is confirmed only after inspection and permissions.</p><button>Submit operator decision</button>
</form></section>@endif
@if($quotation->status->value === 'OPERATIONAL_CONFIRMATION_PENDING' && $quotation->approvedRevision->flight_assignment_id === $assignment->id)
<section class="card"><h2>Final operational confirmation</h2><p>Payment is verified. Provide exact approved reporting and landing details before confirming the booking.</p>
<form method="POST" action="{{ URL::temporarySignedRoute('operator.flights.confirm', $assignment->expires_at, ['assignment' => $assignment]) }}">@csrf<div class="grid">
<div><label for="reporting_at">Reporting date & time</label><input id="reporting_at" name="reporting_at" type="datetime-local" required value="{{ old('reporting_at') }}"></div>
@foreach(['pickup_address'=>'Exact reporting location','dropoff_address'=>'Exact landing / drop-off location','pickup_contact'=>'Pickup contact person','pickup_phone'=>'Pickup contact number','dropoff_contact'=>'Drop-off contact person','dropoff_phone'=>'Drop-off contact number'] as $key => $label)<div><label for="{{ $key }}">{{ $label }}</label><input id="{{ $key }}" name="{{ $key }}" required value="{{ old($key) }}"></div>@endforeach
@foreach(['pickup','dropoff'] as $end)@foreach(['latitude','longitude'] as $axis)<div><label for="{{ $end }}_{{ $axis }}">{{ ucfirst($end) }} {{ $axis }}</label><input id="{{ $end }}_{{ $axis }}" name="{{ $end }}_{{ $axis }}" type="number" step="0.0000001" required value="{{ old($end.'_'.$axis, $quotation->{$end}[$axis]) }}"></div>@endforeach @endforeach
@foreach(['identification'=>'Required identification','security'=>'Reporting and security instructions','baggage_rules'=>'Baggage allowance and restrictions','ground_transfer'=>'Ground transfer details (state if not included)','exit_instructions'=>'Exit and safety instructions'] as $key => $label)<div><label for="{{ $key }}">{{ $label }}</label><textarea id="{{ $key }}" name="{{ $key }}" required>{{ old($key) }}</textarea></div>@endforeach
<div class="wide"><label><input type="checkbox" name="permissions_approved" value="1" @checked(old('permissions_approved'))> Required site inspections and operator / authority landing permissions are approved.</label><label for="permission_notes">Inspection and permission references</label><textarea id="permission_notes" name="permission_notes">{{ old('permission_notes') }}</textarea></div>
</div><button>Confirm booking and send final package</button></form></section>@endif
@if($documents->isNotEmpty())<section class="card"><h2>Supporting documents</h2>@foreach($documents as $document)<p><a href="{{ URL::temporarySignedRoute('operator.flights.document', $assignment->expires_at, ['assignment' => $assignment, 'document' => $document->id]) }}">{{ $document->name }}</a></p>@endforeach</section>@endif
@endsection
