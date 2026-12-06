<x-layouts.app title="Brokerage Profit Margins | JSR Aviation">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted">Super Admin / Commercial Strategy</div>
            <h1>Profit Margin & Broker Markup Configuration</h1>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div style="max-width: 680px;">
        <section class="card" style="border-left: 4px solid #1e40af;">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px;">
                <span style="font-size: 24px;">👑</span>
                <div>
                    <h2 style="margin: 0; font-size: 18px;">Confidential Super Admin Controls</h2>
                    <p class="muted" style="margin: 2px 0 0; font-size: 13px;">This margin is automatically applied to public flight estimates and package prices. Actual profit margins are strictly concealed from non-Super Admin roles.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.margins.update') }}" style="margin-top: 24px;">
                @csrf
                @method('PUT')

                <div style="display: grid; gap: 20px;">
                    <div>
                        <label for="broker_margin_type">Margin Calculation Model *</label>
                        <select id="broker_margin_type" name="broker_margin_type" required>
                            <option value="percent" @selected($marginType === 'percent')>Percentage Markup (% on operator aircraft cost)</option>
                            <option value="fixed" @selected($marginType === 'fixed')>Fixed Brokerage Fee (Flat INR per flight)</option>
                        </select>
                        @error('broker_margin_type') <div class="error-msg" style="color: #dc2626; font-size: 12px; margin-top: 4px;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="broker_margin_value">Margin Value (Percentage % or Flat Amount ₹) *</label>
                        <input id="broker_margin_value" name="broker_margin_value" type="number" step="0.01" min="0" required value="{{ old('broker_margin_value', $marginValue) }}">
                        <p class="muted" style="font-size: 12.5px; margin: 4px 0 0;">
                            Example: <strong>10.00</strong> means 10% added on top of vendor hourly rates. If fixed, <strong>25000</strong> means ₹25,000 flat brokerage.
                        </p>
                        @error('broker_margin_value') <div class="error-msg" style="color: #dc2626; font-size: 12px; margin-top: 4px;">{{ $message }}</div> @enderror
                    </div>

                    <div style="background: #f8fafc; border: 1px solid var(--border-light); border-radius: 8px; padding: 16px; font-size: 13.5px; line-height: 1.6;">
                        <strong>Policy Guarantee:</strong>
                        <ul style="margin: 6px 0 0; padding-left: 20px; color: var(--text-secondary);">
                            <li>Public website visitors always see the all-inclusive customer price with your margin included.</li>
                            <li>Helicopter vendors only see their own net charter payout.</li>
                            <li>Only users with the <strong>Super Admin</strong> role can view this screen or inspect actual profit margins on bookings.</li>
                        </ul>
                    </div>

                    <div>
                        <button class="button" type="submit">Save Margin Configuration</button>
                    </div>
                </div>
            </form>
        </section>
    </div>
</x-layouts.app>
