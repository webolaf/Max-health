<?php

namespace App\Services;

use App\Models\OrderSequence;
use Illuminate\Support\Facades\DB;

/**
 * Transaction-safe, financial-year based document numbering.
 * The sequence row is locked with SELECT ... FOR UPDATE so concurrent
 * requests can never obtain the same number.
 */
class SequenceService
{
    public const ORDER = 'order';

    public function next(string $type): string
    {
        $fy = financial_year();
        $prefix = setting('order_prefix', 'MHC/ORD');

        $number = DB::transaction(function () use ($type, $fy) {
            // Ensure the row exists (unique index guards against a race on insert).
            OrderSequence::query()->insertOrIgnore([
                'type' => $type, 'financial_year' => $fy, 'last_number' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            $sequence = OrderSequence::where('type', $type)->where('financial_year', $fy)->lockForUpdate()->firstOrFail();
            $next = $sequence->last_number + 1;
            OrderSequence::whereKey($sequence->id)->update(['last_number' => $next, 'updated_at' => now()]);

            return $next;
        });

        return sprintf('%s/%s/%06d', rtrim($prefix, '/'), $fy, $number);
    }
}
