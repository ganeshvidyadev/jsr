<x-layouts.app title="Helicopter Packages | JSR Aviation">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px;">
        <div>
            <h1 style="font-size: 24px; font-weight: 800; color: var(--text-primary); margin: 0 0 6px;">
                Helicopter Packages
            </h1>
            <p class="muted" style="margin: 0; font-size: 13.5px;">
                Predefined pilgrimage tours, royal wedding flower showers, corporate travel, and political campaign flying.
            </p>
        </div>

        <div style="display: flex; gap: 10px;">
            <a href="{{ route('admin.packages.create') }}" class="button button-primary">
                + Create New Package
            </a>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success">
            {{ session('status') }}
        </div>
    @endif

    <div class="card" style="padding: 0; overflow: hidden;">
        <table class="table">
            <thead>
                <tr>
                    <th>Package Name</th>
                    <th>Type</th>
                    <th>Hourly Rate</th>
                    <th>Flight Duration</th>
                    <th>Customer Price (With Margin)</th>
                    @if($isSuperAdmin)
                        <th>Operator Base Cost</th>
                        <th>Broker Profit</th>
                    @endif
                    <th>Status</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($packages as $pkg)
                    @php
                        $customerHourly = $marginService->applyMargin($pkg->hourly_price);
                        $customerTotal = $marginService->applyMargin($pkg->total_price);
                        $profitAmount = $marginService->calculateMargin($pkg->total_price);
                    @endphp
                    <tr>
                        <td>
                            <strong style="color: var(--brand-primary); font-size: 14px;">{{ $pkg->name }}</strong>
                            <div class="muted" style="font-size: 11.5px;">Slug: {{ $pkg->slug }}</div>
                        </td>
                        <td>
                            <span class="badge badge-info">{{ str($pkg->package_type)->replace('_', ' ')->title() }}</span>
                        </td>
                        <td>
                            <strong>₹{{ number_format((float) $customerHourly, 2) }}</strong>
                            <span class="muted" style="font-size: 11px;">/ hr</span>
                        </td>
                        <td>
                            {{ number_format((float) $pkg->total_flight_hours, 1) }} hrs
                            <div class="muted" style="font-size: 11px;">{{ str($pkg->pricing_model)->replace('_', ' ')->title() }}</div>
                        </td>
                        <td>
                            <strong style="color: #166534; font-size: 14.5px;">₹{{ number_format((float) $customerTotal, 2) }}</strong>
                        </td>
                        @if($isSuperAdmin)
                            <td>
                                ₹{{ number_format((float) $pkg->total_price, 2) }}
                            </td>
                            <td>
                                <span class="badge badge-success">+₹{{ number_format((float) $profitAmount, 2) }}</span>
                            </td>
                        @endif
                        <td>
                            @if($pkg->is_active)
                                <span class="badge badge-success">Active</span>
                            @else
                                <span class="badge badge-neutral">Inactive</span>
                            @endif
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <a href="{{ route('packages.show', $pkg->slug) }}" target="_blank" class="button button-secondary" style="padding: 4px 10px; font-size: 12px;" title="View on website">
                                Preview ↗
                            </a>
                            <a href="{{ route('admin.packages.edit', $pkg) }}" class="button button-secondary" style="padding: 4px 10px; font-size: 12px;">
                                Edit
                            </a>
                            <form method="POST" action="{{ route('admin.packages.destroy', $pkg) }}" style="display: inline-block;" onsubmit="return confirm('Are you sure you want to delete this package?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="button" style="padding: 4px 10px; font-size: 12px; background: transparent; color: #dc2626; border: 1px solid #fca5a5;">
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $isSuperAdmin ? 9 : 7 }}" style="text-align: center; padding: 40px;" class="muted">
                            No helicopter packages created yet. Click "+ Create New Package" to get started.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($packages->hasPages())
        <div style="margin-top: 18px;">
            {{ $packages->links() }}
        </div>
    @endif
</x-layouts.app>
