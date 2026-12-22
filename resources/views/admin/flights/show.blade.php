<x-layouts.app title="{{ $quotation->reference }} | Booking Details | JSR Aviation">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted"><a href="{{ route('admin.flights.index') }}" style="color: var(--text-muted);">← Bookings</a> / {{ $quotation->reference }}</div>
            <h1>{{ $quotation->reference }}</h1>
        </div>
        <div class="topbar-actions">
            @php
                $badgeClass = match($quotation->status->value) {
                    'BOOKING_CONFIRMED' => 'badge-success',
                    'PAYMENT_SUCCESSFUL', 'OPERATIONAL_CONFIRMATION_PENDING' => 'badge-info',
                    'OPERATOR_APPROVAL_PENDING', 'CUSTOMER_APPROVAL_PENDING' => 'badge-warning',
                    'BOOKING_CANCELLED', 'OPERATOR_REJECTED', 'CUSTOMER_REJECTED' => 'badge-danger',
                    default => 'badge-neutral',
                };
            @endphp
            <span class="badge {{ $badgeClass }}" style="font-size: 13px; padding: 6px 14px;">
                {{ $quotation->status->label() }}
            </span>
            <a class="button button-secondary" href="{{ $quotation->customerUrl() }}" target="_blank">
                <span>View Customer Screen ↗</span>
            </a>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach($errors->all() as $error)<p style="margin: 0;">{{ $error }}</p>@endforeach
        </div>
    @endif

    <!-- Flight Journey & Customer Overview Card -->
    <section class="card">
        <h2>Journey & Customer Overview</h2>
        <div class="detail-grid">
            <div>
                <span class="muted" style="font-size: 12px; font-weight: 600; text-transform: uppercase;">Customer Contact</span>
                <div style="font-size: 16px; font-weight: 700; margin-top: 4px;">{{ $quotation->customer_name }}</div>
                <div style="font-size: 13.5px; color: var(--text-secondary); margin-top: 2px;">
                    ✉️ <a href="mailto:{{ $quotation->email }}">{{ $quotation->email }}</a> · 📞 {{ $quotation->mobile }}
                </div>
            </div>

            <div>
                <span class="muted" style="font-size: 12px; font-weight: 600; text-transform: uppercase;">Routing & Schedule</span>
                <div style="font-size: 14px; margin-top: 8px;">
                    @include('partials.booking-stops', ['booking' => $quotation])
                </div>
                <div style="font-size: 13px; color: var(--text-muted); margin-top: 2px;">
                    Departure: <strong>{{ $quotation->departure_at->format('d M Y, H:i') }} IST</strong>
                    @if($quotation->return_at) · Return: <strong>{{ $quotation->return_at->format('d M Y, H:i') }} IST</strong> @endif
                    ({{ $quotation->trip_type === 'round-trip' ? 'Round Trip' : (count($quotation->stopList()) > 2 ? 'Multi-stop' : 'One-way') }})
                </div>
            </div>

            <div>
                <span class="muted" style="font-size: 12px; font-weight: 600; text-transform: uppercase;">Flight Specifications</span>
                <div style="margin-top: 4px; font-size: 14px;">
                    <strong>{{ $quotation->passengers }}</strong> Passengers ·
                    <strong>{{ $quotation->passenger_weight_kg }} kg</strong> Total Passenger Weight ·
                    <strong>{{ $quotation->baggage_kg }} kg</strong> Baggage
                </div>
                @if($quotation->aircraftType)
                    <div class="muted" style="font-size: 13px; margin-top: 4px;">Helicopter type: <strong>{{ $quotation->aircraftType->name }}</strong></div>
                @endif
            </div>

            <div>
                <span class="muted" style="font-size: 12px; font-weight: 600; text-transform: uppercase;">Commercial State</span>
                <div style="margin-top: 4px;">
                    @if($quotation->payment)
                        <div style="font-weight: 600; font-size: 14px;">
                            Payment: {{ $quotation->payment->reference }} ({{ $quotation->currency }} {{ number_format((float) $quotation->payment->amount, 2) }})
                            <span class="badge {{ $quotation->payment->paid_at ? 'badge-success' : 'badge-warning' }}" style="font-size: 11px;">
                                {{ $quotation->payment->status }}
                            </span>
                        </div>
                        <div class="muted" style="font-size: 12px; margin-top: 2px;">
                            Order: {{ $quotation->payment->gateway_order_id ?? 'None' }} · Gateway Ref: {{ $quotation->payment->gateway_payment_id ?? 'None' }}
                        </div>
                    @else
                        <span class="muted">No payment record created yet.</span>
                    @endif

                    @if($quotation->booking_number)
                        <div style="margin-top: 6px; font-size: 13.5px; font-weight: 600; color: var(--brand-primary);">
                            Booking: {{ $quotation->booking_number }}
                            @if($quotation->invoice_number)
                                · Invoice: {{ $quotation->invoice_number }}
                            @endif
                        </div>
                    @endif

                    @if($quotation->isPaid())
                        <div style="margin-top: 6px; display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
                            @if($quotation->payment_method)
                                <span class="badge badge-info" style="font-size: 11px;">Method: {{ ucwords(str_replace('_', ' ', $quotation->payment_method)) }}</span>
                            @endif
                            @if($quotation->isVendorPaid())
                                <span class="badge badge-success" style="font-size: 11px;">✓ Vendor Paid ({{ $quotation->currency }} {{ number_format((float) $quotation->vendor_paid_amount, 2) }})</span>
                            @else
                                <span class="badge badge-warning" style="font-size: 11px;">Vendor Payment Pending</span>
                            @endif
                            @if(auth()->user()->isSuperAdmin() || auth()->user()->isAdmin() || auth()->user()->can('invoices.manage'))
                                <a href="{{ route('admin.flights.invoice', $quotation) }}" class="button button-secondary button-sm" style="margin-left: 4px;">
                                    📄 Download Invoice (PDF)
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <!-- Operator Assignments Card -->
    <section class="card">
        <h2>Operator Assignments</h2>
        <div style="display: grid; gap: 12px; margin-bottom: 16px;">
            @forelse($quotation->assignments as $assignment)
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; border: 1px solid var(--border-light); border-radius: 8px; background: var(--bg-subtle);">
                    <div>
                        <strong style="font-size: 14px;">{{ $assignment->operator->company_name }}</strong>
                        <div class="muted" style="font-size: 12px;">
                            Status: <span style="font-weight: 600; text-transform: capitalize;">{{ $assignment->status }}</span>
                            @if($assignment->rejection_reason) · Reason: {{ $assignment->rejection_reason }} @endif
                            · Assignment expires: {{ $assignment->expires_at->format('d M Y, H:i') }} IST
                        </div>
                    </div>
                    <div>
                        @if($assignment->status === 'approved')
                            <span class="badge badge-success">Approved Final Quote</span>
                        @elseif($assignment->status === 'rejected')
                            <span class="badge badge-danger">Rejected</span>
                        @else
                            <span class="badge badge-warning">Awaiting Operator</span>
                        @endif
                    </div>
                </div>
            @empty
                <p class="muted">No operator has been assigned yet.</p>
            @endforelse
        </div>

        @if(in_array($quotation->status->value, ['OPERATOR_APPROVAL_PENDING', 'OPERATOR_REJECTED']))
            <div style="padding-top: 16px; border-top: 1px solid var(--border-light);">
                <form method="POST" action="{{ route('admin.flights.assign', $quotation) }}" style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
                    @csrf
                    <div style="flex: 1; min-width: 240px;">
                        <label for="operator_id">Assign to Eligible Operator Account</label>
                        <select name="operator_id" id="operator_id" required>
                            @foreach($operators as $operator)
                                <option value="{{ $operator->id }}">{{ $operator->company_name }} ({{ $operator->base_location ?? 'Base not set' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="button" type="submit">Assign & Dispatch Operator Request</button>
                </form>
            </div>
        @endif
    </section>

    @if((auth()->user()->isSuperAdmin() || auth()->user()->isAdmin() || auth()->user()->isSales()) && in_array($quotation->status->value, ['OPERATOR_APPROVAL_PENDING', 'OPERATOR_REJECTED', 'CUSTOMER_APPROVAL_PENDING']))
        @php
            $baseRevision = $quotation->approvedRevision ?? $quotation->revisions->last();
            $defaultOperatorId = old('operator_id', $quotation->operator_id ?? $quotation->assignments->first()?->operator_id ?? $quoteOperators->first()?->id);
            $defaultValidUntil = old('valid_until', now()->addDay()->min($quotation->departure_at->copy()->subHour())->format('Y-m-d\TH:i'));
            $operatorAircraftMap = $quoteOperators->mapWithKeys(fn ($op) => [
                $op->id => $op->aircraft->map(fn ($ac) => [
                    'id' => $ac->id,
                    'label' => ($ac->type?->name ?? 'Helicopter').' · '.$ac->registration_number,
                ])->values(),
            ]);
        @endphp
        <section class="card" style="border-left: 4px solid var(--brand-primary);">
            <h2>Accept &amp; Update Quotation on Behalf of Operator</h2>
            <p class="muted">When an operator confirms availability or sends updated charges by email instead of the portal, Admin, Super Admin, or Sales Person can submit and approve the final quotation here.</p>

            <form method="POST" action="{{ route('admin.flights.operator-quote', $quotation) }}" style="margin-top: 16px;">
                @csrf
                <div class="form-grid">
                    <div>
                        <label for="behalf_operator_id">Operator *</label>
                        <select id="behalf_operator_id" name="operator_id" required>
                            @foreach($quoteOperators as $op)
                                <option value="{{ $op->id }}" @selected((int) $defaultOperatorId === $op->id)>{{ $op->company_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="behalf_aircraft_id">Helicopter *</label>
                        <select id="behalf_aircraft_id" name="aircraft_id" required>
                            @foreach(($operatorAircraftMap[$defaultOperatorId] ?? collect()) as $ac)
                                <option value="{{ $ac['id'] }}" @selected((int) old('aircraft_id', $baseRevision?->aircraft_id) === $ac['id'])>{{ $ac['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="behalf_hourly_price">Hourly Price ({{ $quotation->currency }}) *</label>
                        <input id="behalf_hourly_price" name="hourly_price" type="number" step="0.01" min="1" required value="{{ old('hourly_price', $baseRevision?->hourly_price) }}">
                    </div>

                    <div>
                        <label for="behalf_flight_hours">Journey Flying Hours *</label>
                        <input id="behalf_flight_hours" name="flight_hours" type="number" step="0.0001" min="0.1" required value="{{ old('flight_hours', $baseRevision?->flight_hours) }}">
                    </div>

                    <div>
                        <label for="behalf_ferry_hours">Ferry / Positioning Hours *</label>
                        <input id="behalf_ferry_hours" name="ferry_hours" type="number" step="0.0001" min="0" required value="{{ old('ferry_hours', $baseRevision?->ferry_hours ?? 0) }}">
                    </div>

                    <div>
                        <label for="behalf_valid_until">Quotation Valid Until (IST) *</label>
                        <input id="behalf_valid_until" name="valid_until" type="datetime-local" required value="{{ $defaultValidUntil }}">
                    </div>

                    @if($baseRevision)
                        @foreach($baseRevision->charges() as $charge)
                            @continue($charge->code === 'flying')
                            <div>
                                <label for="behalf_charge_{{ $charge->code }}">{{ $charge->label }} ({{ $quotation->currency }})</label>
                                <input id="behalf_charge_{{ $charge->code }}" name="charges[{{ $charge->code }}]" type="number" step="0.01" min="0" required value="{{ old('charges.'.$charge->code, $charge->amount) }}">
                            </div>
                        @endforeach
                    @endif

                    <div class="full-width">
                        <label for="behalf_notes">Notes / Operator Email Confirmation Reference</label>
                        <textarea id="behalf_notes" name="notes" rows="2" placeholder="e.g. Operator confirmed availability &amp; pricing via email reply.">{{ old('notes') }}</textarea>
                    </div>

                    <div class="full-width">
                        <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
                            <input type="checkbox" name="availability_confirmed" value="1" required @checked(old('availability_confirmed', true)) style="width: auto;">
                            <span>Confirm helicopter availability &amp; send updated quotation to customer</span>
                        </label>
                    </div>
                </div>

                <div style="margin-top: 14px; display: flex; justify-content: flex-end;">
                    <button class="button" type="submit">Approve &amp; Send Updated Quotation to Customer</button>
                </div>
            </form>
        </section>

        <script>
            (() => {
                const opSelect = document.getElementById('behalf_operator_id');
                const acSelect = document.getElementById('behalf_aircraft_id');
                if (!opSelect || !acSelect) return;
                const map = @json($operatorAircraftMap);
                opSelect.addEventListener('change', () => {
                    const list = map[opSelect.value] || [];
                    acSelect.innerHTML = '';
                    list.forEach((item) => {
                        const opt = document.createElement('option');
                        opt.value = item.id;
                        opt.textContent = item.label;
                        acSelect.appendChild(opt);
                    });
                });
            })();
        </script>
    @endif

    @if((auth()->user()->isSuperAdmin() || auth()->user()->isAdmin()) && $quotation->approved_revision_id && !$quotation->isPaid() && in_array($quotation->status->value, ['CUSTOMER_APPROVAL_PENDING', 'CUSTOMER_ACCEPTED', 'PAYMENT_PENDING', 'PAYMENT_FAILED']))
        <section class="card" style="border-left: 4px solid #16a34a;">
            <h2>Mark Customer Payment Done</h2>
            <p class="muted">
                Vendor quotation has been approved for <strong>{{ $quotation->currency }} {{ number_format((float) ($quotation->approvedRevision?->total ?? $quotation->total_amount), 2) }}</strong>.
                Admin or Super Admin can mark the customer payment as done once payment is received.
            </p>

            <form method="POST" action="{{ route('admin.flights.mark-payment-done', $quotation) }}" style="margin-top: 16px;">
                @csrf
                <div class="form-grid">
                    <div>
                        <label for="mark_payment_method">Payment Method *</label>
                        <select id="mark_payment_method" name="payment_method" required>
                            @foreach([
                                'bank_transfer' => 'Bank Transfer (NEFT / RTGS / IMPS)',
                                'upi' => 'UPI',
                                'cheque' => 'Cheque / DD',
                                'cash' => 'Cash',
                                'card' => 'Card / Manual Gateway',
                                'other' => 'Other',
                            ] as $methodKey => $methodLabel)
                                <option value="{{ $methodKey }}" @selected(old('payment_method', 'bank_transfer') === $methodKey)>{{ $methodLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="mark_payment_reference">Payment Reference / UTR (Optional)</label>
                        <input id="mark_payment_reference" name="payment_reference" type="text" maxlength="120" value="{{ old('payment_reference') }}" placeholder="e.g. UTR / Bank Ref / Cheque No.">
                    </div>

                    <div class="full-width">
                        <label for="mark_payment_notes">Payment Remarks (Optional)</label>
                        <textarea id="mark_payment_notes" name="payment_notes" rows="2" placeholder="e.g. Verified receipt in JSR Aviation Private Limited bank account.">{{ old('payment_notes') }}</textarea>
                    </div>
                </div>

                <div style="margin-top: 14px; display: flex; justify-content: flex-end;">
                    <button class="button" type="submit" style="background: #15803d;">
                        ✓ Mark Payment Done
                    </button>
                </div>
            </form>
        </section>
    @endif

    @if((auth()->user()->isSuperAdmin() || auth()->user()->isAdmin()) && $quotation->isPaid() && $quotation->approved_revision_id)
        @php
            $vendorRev = $quotation->approvedRevision;
            $vendorOperator = $vendorRev?->assignment?->operator ?? $quotation->operator;
            $vendorBrokerage = (float) ($vendorRev?->charges()->firstWhere('code', 'brokerage')?->amount ?? 0);
            $defaultVendorAmount = max(0, (float) ($vendorRev?->total ?? $quotation->total_amount) - $vendorBrokerage);
        @endphp
        @if(! $quotation->isVendorPaid())
            <section class="card" style="border-left: 4px solid #2563eb;">
                <h2>Payment to Vendor (Operator Payout)</h2>
                <p class="muted">
                    Customer payment is verified (<strong>{{ $quotation->currency }} {{ number_format((float) ($quotation->payment?->amount ?? $quotation->total_amount), 2) }}</strong>).
                    Record payment to <strong>{{ $vendorOperator?->company_name ?? 'Helicopter Vendor' }}</strong>
                    @if($vendorOperator?->email) ({{ $vendorOperator->email }}) @endif
                    to send the booking confirmation email to the vendor and send the PDF Tax Invoice (JSR AVIATION PRIVATE LIMITED) to the customer.
                </p>

                <form method="POST" action="{{ route('admin.flights.vendor-payment', $quotation) }}" style="margin-top: 16px;">
                    @csrf
                    <div class="form-grid">
                        <div>
                            <label for="vendor_paid_amount">Vendor Payment Amount ({{ $quotation->currency }}) *</label>
                            <input id="vendor_paid_amount" name="vendor_paid_amount" type="number" step="0.01" min="0.01" required value="{{ old('vendor_paid_amount', number_format($defaultVendorAmount, 2, '.', '')) }}">
                        </div>

                        <div>
                            <label for="vendor_payment_method">Vendor Payment Method *</label>
                            <select id="vendor_payment_method" name="vendor_payment_method" required>
                                @foreach([
                                    'bank_transfer' => 'Bank Transfer (NEFT / RTGS / IMPS)',
                                    'upi' => 'UPI',
                                    'cheque' => 'Cheque / DD',
                                    'cash' => 'Cash',
                                    'other' => 'Other',
                                ] as $methodKey => $methodLabel)
                                    <option value="{{ $methodKey }}" @selected(old('vendor_payment_method', 'bank_transfer') === $methodKey)>{{ $methodLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="vendor_payment_reference">Vendor Payout Reference / UTR (Optional)</label>
                            <input id="vendor_payment_reference" name="vendor_payment_reference" type="text" maxlength="120" value="{{ old('vendor_payment_reference') }}" placeholder="e.g. UTR / Bank Transfer Ref">
                        </div>

                        <div class="full-width">
                            <label for="vendor_payment_notes">Vendor Payment Notes (Optional)</label>
                            <textarea id="vendor_payment_notes" name="vendor_payment_notes" rows="2" placeholder="Optional remarks for operator payout settlement...">{{ old('vendor_payment_notes') }}</textarea>
                        </div>
                    </div>

                    <div style="margin-top: 14px; display: flex; justify-content: flex-end;">
                        <button class="button" type="submit">
                            Pay to Vendor &amp; Send Confirmation + Customer Invoice (PDF)
                        </button>
                    </div>
                </form>
            </section>
        @else
            <section class="card" style="border-left: 4px solid #16a34a; background: #f0fdf4;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <h2 style="margin: 0 0 6px; color: #166534;">✓ Vendor Payment Completed</h2>
                        <div style="font-size: 13.5px; color: #1e293b;">
                            Paid <strong>{{ $quotation->currency }} {{ number_format((float) $quotation->vendor_paid_amount, 2) }}</strong>
                            to <strong>{{ $vendorOperator?->company_name ?? 'Vendor' }}</strong>
                            via <strong>{{ ucwords(str_replace('_', ' ', (string) $quotation->vendor_payment_method)) }}</strong>
                            · Ref: <strong>{{ $quotation->vendor_payment_reference }}</strong>
                            @if($quotation->vendor_paid_at)
                                · {{ $quotation->vendor_paid_at->format('d M Y, H:i') }} IST
                            @endif
                        </div>
                        <div class="muted" style="font-size: 12px; margin-top: 4px;">
                            Booking confirmation mail sent to vendor ({{ $vendorOperator?->email }}) &amp; PDF Tax Invoice (JSR AVIATION PRIVATE LIMITED) sent to customer ({{ $quotation->email }}).
                        </div>
                    </div>
                    <div>
                        <a href="{{ route('admin.flights.invoice', $quotation) }}" class="button button-secondary button-sm">
                            📄 Download Tax Invoice (PDF)
                        </a>
                    </div>
                </div>
            </section>
        @endif
    @endif

    <!-- Preserved Quotation Revisions -->
    <section class="card">
        <h2>Preserved quotation revisions</h2>
        <p class="muted">Every operator submission or price revision is archived with complete line-item breakdown.</p>
        @foreach($quotation->revisions as $revision)
            <details style="margin-top: 12px;" @if($loop->last) open @endif>
                <summary style="font-size: 14px;">
                    Revision {{ $revision->number }} · 
                    <span class="badge {{ $revision->kind === 'operator' ? 'badge-info' : 'badge-neutral' }}">{{ $revision->kind }}</span> · 
                    <strong>{{ $revision->currency }} {{ number_format((float) $revision->total, 2) }}</strong>
                    @if($revision->assignment?->operator) · Operator: {{ $revision->assignment->operator->company_name }} @endif
                    @if($revision->id === $quotation->approved_revision_id) · <span class="badge badge-success">Approved Revision</span> @endif
                </summary>

                <div style="padding-top: 14px;">
                    @if($revision->notes)
                        <p style="background: var(--bg-muted); padding: 10px 14px; border-radius: 6px; font-size: 13px;">
                            <strong>Operator Notes:</strong> {{ $revision->notes }}
                        </p>
                    @endif

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin: 14px 0; background: var(--bg-subtle); padding: 12px; border-radius: 8px;">
                        <div><span class="muted" style="font-size: 11px;">AIR DISTANCE</span><div><strong>{{ number_format((float) $revision->air_distance_km, 1) }} km</strong></div></div>
                        <div><span class="muted" style="font-size: 11px;">FLIGHT HOURS</span><div><strong>{{ number_format((float) $revision->flight_hours, 2) }} hrs</strong></div></div>
                        <div><span class="muted" style="font-size: 11px;">BILLABLE HOURS</span><div><strong>{{ number_format((float) $revision->billable_hours, 2) }} hrs</strong></div></div>
                        <div><span class="muted" style="font-size: 11px;">FERRY POSITIONING</span><div><strong>{{ number_format((float) $revision->ferry_hours, 2) }} hrs</strong></div></div>
                        <div><span class="muted" style="font-size: 11px;">HOURLY RATE</span><div><strong>{{ $revision->currency }} {{ number_format((float) $revision->hourly_price, 2) }}</strong></div></div>
                    </div>

                    <div class="table-scroll" style="margin-top: 8px;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Charge Component</th>
                                    <th style="text-align: right;">Amount ({{ $revision->currency }})</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($revision->charges() as $charge)
                                <tr>
                                    <td>{{ $charge->label }}</td>
                                    <td style="text-align: right; font-weight: 500;">{{ number_format((float) $charge->amount, 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th style="font-size: 14px;">Total Payable</th>
                                    <th style="text-align: right; font-size: 16px; color: var(--brand-primary);">
                                        {{ $revision->currency }} {{ number_format((float) $revision->total, 2) }}
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    @if(auth()->user()->isSuperAdmin())
                        @php
                            $brokerageCharge = (float)($revision->charges()->firstWhere('code', 'brokerage')?->amount ?? 0);
                            $vendorCost = (float)$revision->total - $brokerageCharge;
                            $marginPct = $vendorCost > 0 ? round(($brokerageCharge / $vendorCost) * 100, 1) : 0;
                        @endphp
                        <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 14px; margin-top: 14px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                            <div>
                                <strong style="color: #1e40af; font-size: 13px;">👑 Super Admin Confidential Profit Analysis:</strong>
                                <div style="font-size: 12.5px; color: #334155; margin-top: 2px;">
                                    Estimated Vendor Payout: <strong>{{ $revision->currency }} {{ number_format($vendorCost, 2) }}</strong> · 
                                    Customer Price: <strong>{{ $revision->currency }} {{ number_format((float) $revision->total, 2) }}</strong>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 11px; text-transform: uppercase; color: #1e40af; font-weight: 700;">Gross Margin / Actual Profit</div>
                                <div style="font-size: 18px; font-weight: 800; color: #15803d;">
                                    {{ $revision->currency }} {{ number_format($brokerageCharge, 2) }} <span style="font-size: 13px; font-weight: 600;">({{ $marginPct }}%)</span>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </details>
        @endforeach
    </section>

    <!-- Payment Gateway Reconciliation -->
    @if($quotation->payment && !$quotation->payment->gateway_order_id)
        @can('payments.manage')
        <section class="card" style="border-left: 4px solid #f59e0b;">
            <h2>Reconcile Gateway Order</h2>
            <p class="muted">Find the order with receipt <strong>{{ $quotation->payment->reference }}</strong> in Razorpay. Its amount, currency and receipt will be verified before linking.</p>
            <form method="POST" action="{{ route('admin.flights.reconcile', $quotation) }}" style="display: flex; gap: 12px; align-items: flex-end; margin-top: 14px;">
                @csrf
                <div style="flex: 1; max-width: 400px;">
                    <label for="gateway_order_id">Razorpay Order ID</label>
                    <input id="gateway_order_id" name="gateway_order_id" required placeholder="order_...">
                </div>
                <button class="button" type="submit">Verify & Link Order</button>
            </form>
        </section>
        @endcan
    @endif

    <!-- Operational Management: Cancellation & Refund -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); gap: 20px;">
        @can('bookings.manage')
        @if(in_array($quotation->status->value, ['ESTIMATE_GENERATED', 'OPERATOR_APPROVAL_PENDING', 'OPERATOR_REJECTED', 'CUSTOMER_APPROVAL_PENDING', 'CUSTOMER_REJECTED', 'OPERATIONAL_CONFIRMATION_PENDING', 'BOOKING_CONFIRMED']))
        <section class="card">
            <h2>Cancel Request / Booking</h2>
            <p class="muted">Cancelling stops pending operator reviews and queues cancellation notifications.</p>
            <form method="POST" action="{{ route('admin.flights.cancel', $quotation) }}" style="margin-top: 14px;">
                @csrf
                <label for="cancel-reason">Cancellation Reason *</label>
                <textarea id="cancel-reason" name="reason" required placeholder="State operational reason for cancellation..."></textarea>
                <button class="button button-secondary" style="color: #991b1b; border-color: #fca5a5; margin-top: 12px;" type="submit">
                    Cancel Request
                </button>
            </form>
        </section>
        @endif
        @endcan

        @if($quotation->status->value === 'BOOKING_CANCELLED' && $quotation->payment?->paid_at)
        @can('refunds.manage')
        <section class="card" style="border-left: 4px solid #ef4444;">
            <h2>Request Full Refund</h2>
            <p class="muted">{{ $quotation->currency }} {{ number_format((float) $quotation->payment->amount, 2) }} will be submitted to the payment gateway for refund.</p>
            <form method="POST" action="{{ route('admin.flights.refund', $quotation) }}" style="margin-top: 14px;">
                @csrf
                <label for="refund-reason">Refund Justification *</label>
                <textarea id="refund-reason" name="reason" required placeholder="Reason for refund authorization..."></textarea>
                <button class="button" style="background: #dc2626; margin-top: 12px;" type="submit">
                    Authorize & Request Refund
                </button>
            </form>
        </section>
        @endcan
        @endif
    </div>

    <!-- Email Delivery Queue Card -->
    <section class="card table-scroll" style="margin-top: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
            <div>
                <h2 style="margin: 0;">Email Delivery & Retry Queue</h2>
                <p class="muted" style="margin: 4px 0 0;">Outbound automated notifications for customer, operator and operations desk.</p>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Recipient / Subject</th>
                    <th>Audience</th>
                    <th>Delivery Status</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($deliveries as $delivery)
                <tr>
                    <td>
                        <div style="font-weight: 600;">{{ $delivery->recipient }}</div>
                        <div class="muted" style="font-size: 12px;">
                            {{ $delivery->subject }}
                            @if(!empty($delivery->attach_invoice))
                                <span class="badge badge-success" style="font-size: 10px; margin-left: 4px;">📎 Tax Invoice PDF</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        <span class="badge badge-info" style="font-size: 11px;">{{ $delivery->audience }}</span>
                    </td>
                    <td>
                        @if($delivery->sent_at)
                            <span class="badge badge-success">Sent {{ \Illuminate\Support\Carbon::parse($delivery->sent_at)->format('d M Y, H:i') }} IST</span>
                        @else
                            <span class="badge badge-warning">Queued</span>
                        @endif
                        <div class="muted" style="font-size: 11px; margin-top: 2px;">
                            {{ $delivery->attempts }} attempts @if($delivery->last_error) · Error: {{ $delivery->last_error }} @endif
                        </div>
                    </td>
                    <td style="text-align: right;">
                        <div class="email-actions" style="justify-content: flex-end;">
                            <button type="button" class="button button-secondary button-sm" data-mail-preview="{{ route('admin.flights.email-preview', ['quotation' => $quotation, 'delivery' => $delivery->id]) }}" data-mail-subject="{{ $delivery->subject }}" data-mail-recipient="{{ $delivery->recipient }}" aria-haspopup="dialog" aria-controls="mail-preview-modal">
                                View mail
                            </button>
                            @can('documents.manage')
                            <form method="POST" action="{{ route('admin.flights.resend', $quotation) }}" style="display: inline;">
                                @csrf
                                <input type="hidden" name="delivery_id" value="{{ $delivery->id }}">
                                <button class="button button-subtle button-sm" type="submit">Resend</button>
                            </form>
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="muted" style="text-align: center; padding: 24px;">No email deliveries recorded.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <!-- Audit and Status History Card -->
    <section class="card table-scroll" style="margin-top: 24px;">
        <h2>Audit and Status History</h2>
        <p class="muted" style="margin-bottom: 14px;">Immutable chronological record of actions, role actors, transitions and notes.</p>
        <table>
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Actor & Role</th>
                    <th>Action</th>
                    <th>Transition Details / Reason</th>
                </tr>
            </thead>
            <tbody>
                @forelse($events as $event)
                <tr>
                    <td style="white-space: nowrap; font-size: 12.5px; color: var(--text-muted);">
                        {{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d M Y, H:i') }} IST
                    </td>
                    <td>
                        <span class="badge badge-neutral" style="font-size: 11px;">{{ $event->role }}</span>
                        <div class="muted" style="font-size: 11px; margin-top: 2px;">
                            {{ $event->user_id ? 'User #'.$event->user_id : 'System / Link' }}
                        </div>
                    </td>
                    <td style="font-weight: 600;">
                        {{ $event->action }}
                    </td>
                    <td>
                        @if($event->from_status || $event->to_status)
                            <div style="font-size: 12px; font-weight: 500; color: var(--brand-primary);">
                                {{ $event->from_status ?? 'Initial' }} → {{ $event->to_status }}
                            </div>
                        @endif
                        @if($event->reason)
                            <div class="muted" style="font-size: 12px; margin-top: 2px;">{{ $event->reason }}</div>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="muted" style="text-align: center; padding: 20px;">No audit events recorded.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <style>
        .email-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .mail-preview-modal {
            width: min(920px, calc(100vw - 32px));
            max-height: 90vh;
            padding: 28px;
            border: 1px solid var(--border-light);
            border-radius: 16px;
            background: #ffffff;
            color: var(--text-primary);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }
        .mail-preview-modal::backdrop {
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(2px);
        }
        .mail-preview-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            gap: 16px;
            margin-bottom: 16px;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--border-light);
        }
        .mail-preview-header h2 { margin: 0; font-size: 18px; font-weight: 700; }
        .mail-preview-meta { overflow-wrap: anywhere; background: var(--bg-muted); padding: 12px 16px; border-radius: 8px; font-size: 13px; }
        .mail-preview-meta p { margin: 4px 0; }
        .mail-preview-frame {
            width: 100%;
            height: 55vh;
            border: 1px solid var(--border-light);
            border-radius: 8px;
            background: white;
            color-scheme: light;
            margin-top: 14px;
        }
        .mail-preview-modal [hidden] { display: none !important; }
    </style>

    <dialog id="mail-preview-modal" class="mail-preview-modal" aria-labelledby="mail-preview-title" aria-describedby="mail-preview-description">
        <div class="mail-preview-header">
            <h2 id="mail-preview-title">Email Delivery Preview</h2>
            <form method="dialog"><button type="submit" class="button button-secondary button-sm" autofocus>Close Preview</button></form>
        </div>
        <div class="mail-preview-meta">
            <p><strong>To:</strong> <span id="mail-preview-recipient"></span></p>
            <p><strong>Subject:</strong> <span id="mail-preview-subject"></span></p>
        </div>
        <p class="muted" id="mail-preview-description" style="font-size: 12px; margin-top: 8px;">Preview generated using current quotation details. Links are rendered inert for preview safety.</p>
        <p id="mail-preview-status" role="status" style="margin-top: 16px;">Loading email content…</p>
        <iframe id="mail-preview-frame" class="mail-preview-frame" title="Email body preview" sandbox="" referrerpolicy="no-referrer" hidden></iframe>
    </dialog>

    <script>
    (() => {
        const modal = document.getElementById('mail-preview-modal');
        const frame = document.getElementById('mail-preview-frame');
        const status = document.getElementById('mail-preview-status');
        let pending = null;
        let opener = null;

        document.querySelectorAll('[data-mail-preview]').forEach(button => {
            button.addEventListener('click', async () => {
                pending?.abort();
                const controller = new AbortController();
                pending = controller;
                opener = button;
                document.getElementById('mail-preview-recipient').textContent = button.dataset.mailRecipient;
                document.getElementById('mail-preview-subject').textContent = button.dataset.mailSubject;
                frame.hidden = true;
                frame.removeAttribute('srcdoc');
                status.hidden = false;
                status.textContent = 'Loading email…';
                modal.showModal();

                try {
                    const response = await fetch(button.dataset.mailPreview, {
                        headers: {Accept: 'text/html'},
                        signal: controller.signal,
                        cache: 'no-store'
                    });
                    if (!response.ok || response.redirected) {
                        throw new Error('Preview unavailable');
                    }
                    const html = await response.text();
                    if (controller.signal.aborted) return;
                    const preview = new DOMParser().parseFromString(html, 'text/html');
                    preview.querySelectorAll('a').forEach(link => link.removeAttribute('href'));
                    frame.srcdoc = '<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; style-src \'unsafe-inline\'; img-src data:; base-uri \'none\'; form-action \'none\'">' + preview.documentElement.outerHTML;
                    frame.hidden = false;
                    status.hidden = true;
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        status.textContent = 'Unable to load this email. Close the preview and try again.';
                    }
                }
            });
        });
        modal.addEventListener('close', () => {
            pending?.abort();
            frame.removeAttribute('srcdoc');
            frame.hidden = true;
            opener?.focus();
        });
        modal.addEventListener('click', event => {
            if (event.target !== modal) return;
            const bounds = modal.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) {
                modal.close();
            }
        });
    })();
    </script>
</x-layouts.app>
