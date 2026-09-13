<x-layouts.app title="{{ $operator->company_name }}"><div class="topbar"><div><span class="muted">{{ $operator->operator_number }}</span><h1>{{ $operator->company_name }}</h1></div><a class="button" href="{{ route('admin.operators.edit',$operator) }}">Edit</a></div>
@if(session('status'))<p>{{ session('status') }}</p>
@endif
<section class="card"><p>Status: <strong>{{ str($operator->status->value)->replace('-',' ')->title() }}</strong></p><p>{{ $operator->contact_person }} · {{ $operator->email }} · {{ $operator->phone }}</p><p>Base: {{ $operator->base_location ?: 'Not set' }}</p>
@can('operators.verify')@if($operator->status !== \App\Enums\OperatorStatus::Verified)<form method="POST" action="{{ route('admin.operators.verify',$operator) }}">
@csrf @method('PATCH')<input name="notes" required minlength="5" placeholder="Verification evidence / approval note" style="padding:10px;width:60%"><button class="button">Verify operator</button></form>
@endif
@endcan
<h2>Aircraft</h2>
@forelse($operator->aircraft as $aircraft)<p><a href="{{ route('admin.aircraft.show',$aircraft) }}">{{ $aircraft->registration_number }}</a> — {{ $aircraft->type->name }} — {{ $aircraft->passenger_capacity }} passengers</p>
@empty<p class="muted">No aircraft registered.</p>
@endforelse
<h2>Status history</h2>
@foreach($operator->statusHistories as $history)<p class="muted">{{ $history->created_at->format('d M Y H:i') }} — {{ str($history->to_status)->replace('-',' ')->title() }} — {{ $history->changedBy?->name ?? 'System' }}</p>
@endforeach
</section></x-layouts.app>
