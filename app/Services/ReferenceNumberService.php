<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

class ReferenceNumberService
{
    /**
     * Create a new class instance.
     */
    public function next(string $type, ?int $year = null): string
    {
        $year ??= now()->year;

        return DB::transaction(function () use ($type, $year): string {
            DocumentSequence::query()->firstOrCreate(['type' => $type, 'year' => $year]);
            $sequence = DocumentSequence::query()->where('type', $type)->where('year', $year)->lockForUpdate()->firstOrFail();
            $sequence->increment('last_number');

            return sprintf('%s-%d-%06d', $type, $year, $sequence->fresh()->last_number);
        }, 3);
    }
}
