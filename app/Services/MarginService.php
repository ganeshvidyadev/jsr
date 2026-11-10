<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class MarginService
{
    public const DEFAULT_MARGIN_TYPE = 'percent';

    public const DEFAULT_MARGIN_VALUE = 10.0; // 10% standard brokerage margin

    public function getMarginType(): string
    {
        return DB::table('flight_settings')->where('key', 'broker_margin_type')->value('value') ?? self::DEFAULT_MARGIN_TYPE;
    }

    public function getMarginValue(): float
    {
        $val = DB::table('flight_settings')->where('key', 'broker_margin_value')->value('value');

        return $val !== null ? (float) $val : self::DEFAULT_MARGIN_VALUE;
    }

    /**
     * Calculate the gross margin amount based on base operator cost.
     */
    public function calculateMargin(float|int $baseAmount): float
    {
        $base = (float) $baseAmount;
        if ($base <= 0) {
            return 0.0;
        }

        $type = $this->getMarginType();
        $value = $this->getMarginValue();

        if ($type === 'fixed') {
            return round($value, 2);
        }

        // Percentage markup
        return round($base * ($value / 100.0), 2);
    }

    /**
     * Return customer price after applying Super Admin margin.
     */
    public function applyMargin(float|int $baseAmount): float
    {
        $base = (float) $baseAmount;

        return round($base + $this->calculateMargin($base), 2);
    }

    /**
     * Update brokerage margin settings. Only Super Admin is authorized.
     *
     * @throws AuthorizationException
     */
    public function updateMargin(string $type, float $value, ?User $user = null): void
    {
        if ($user && ! $user->isSuperAdmin()) {
            throw new AuthorizationException('Only Super Admin is authorized to configure profit margins.');
        }

        DB::table('flight_settings')->updateOrInsert(
            ['key' => 'broker_margin_type'],
            ['value' => $type === 'fixed' ? 'fixed' : 'percent']
        );

        DB::table('flight_settings')->updateOrInsert(
            ['key' => 'broker_margin_value'],
            ['value' => (string) max(0, $value)]
        );
    }

    /**
     * Check if the authenticated user is allowed to view confidential vendor cost and actual profit.
     * Strictly reserved for Super Admin.
     */
    public function canViewProfit(?User $user): bool
    {
        return $user !== null && $user->isSuperAdmin();
    }
}
