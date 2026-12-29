<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductAvailabilityLog;
use App\Models\User;
use App\Notifications\ProductUnavailableNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class StockService
{
    public function __construct(protected AuditLogger $audit) {}

    /**
     * Change availability and/or tracked quantity, recording history and an audit entry.
     */
    public function update(Product $product, string $availability, ?bool $trackQuantity = null, ?int $quantity = null, string $source = 'manual', ?string $remarks = null): bool
    {
        $track = $trackQuantity ?? $product->track_quantity;
        $newQty = $track ? max(0, (int) ($quantity ?? $product->available_quantity ?? 0)) : null;

        // A tracked product with zero quantity cannot be "in stock".
        if ($track && $newQty === 0 && $availability === 'in_stock') {
            $availability = 'out_of_stock';
        }

        $old = ['availability' => $product->availability, 'track_quantity' => $product->track_quantity, 'available_quantity' => $product->available_quantity];
        if ($old['availability'] === $availability && (bool) $old['track_quantity'] === (bool) $track && $old['available_quantity'] === $newQty) {
            return false;
        }

        DB::transaction(function () use ($product, $availability, $track, $newQty, $old, $source, $remarks) {
            $product->forceFill(['availability' => $availability, 'track_quantity' => $track, 'available_quantity' => $newQty])->save();
            $this->logHistory($product, $old['availability'], $availability, $old['available_quantity'], $newQty, $source, $remarks);
            $this->audit->log('stock_updated', 'stock', $product->id, $old, [
                'availability' => $availability, 'track_quantity' => $track, 'available_quantity' => $newQty, 'source' => $source,
            ]);
        });

        return true;
    }

    /**
     * Deduct tracked stock for confirmed order lines. Must be called inside a transaction.
     * Rows are locked to avoid overselling under concurrent confirmations.
     *
     * @param  array<int,int>  $quantities  product_id => quantity
     * @return array<int,string> errors keyed by product id
     */
    public function reserve(array $quantities, string $reference): array
    {
        $products = Product::withTrashed()->whereIn('id', array_keys($quantities))->lockForUpdate()->get()->keyBy('id');
        $errors = [];
        foreach ($quantities as $productId => $qty) {
            $p = $products[$productId] ?? null;
            if ($p && $p->track_quantity && $qty > (int) $p->available_quantity) {
                $errors[$productId] = "{$p->name}: only {$p->available_quantity} {$p->order_unit}(s) available, {$qty} requested.";
            }
        }
        if ($errors) {
            return $errors;
        }

        foreach ($quantities as $productId => $qty) {
            $p = $products[$productId] ?? null;
            if (! $p || ! $p->track_quantity || $qty < 1) {
                continue;
            }
            $oldQty = (int) $p->available_quantity;
            $newQty = $oldQty - $qty;
            $oldAvail = $p->availability;
            $p->forceFill(['available_quantity' => $newQty, 'availability' => $newQty === 0 ? 'out_of_stock' : $p->availability])->save();
            $this->logHistory($p, $oldAvail, $p->availability, $oldQty, $newQty, 'order', "Reserved for {$reference}");

            if ($newQty === 0) {
                DB::afterCommit(fn () => Notification::send(User::admins()->get(), new ProductUnavailableNotification($p)));
            }
        }

        return [];
    }

    /** Return previously reserved stock (e.g. confirmed order cancelled). */
    public function release(array $quantities, string $reference): void
    {
        $products = Product::withTrashed()->whereIn('id', array_keys($quantities))->lockForUpdate()->get();
        foreach ($products as $p) {
            $qty = (int) ($quantities[$p->id] ?? 0);
            if (! $p->track_quantity || $qty < 1) {
                continue;
            }
            $oldQty = (int) $p->available_quantity;
            $oldAvail = $p->availability;
            $p->forceFill([
                'available_quantity' => $oldQty + $qty,
                'availability' => $oldAvail === 'out_of_stock' ? 'in_stock' : $oldAvail,
            ])->save();
            $this->logHistory($p, $oldAvail, $p->availability, $oldQty, $oldQty + $qty, 'order', "Released from {$reference}");
        }
    }

    protected function logHistory(Product $product, ?string $oldAvail, string $newAvail, ?int $oldQty, ?int $newQty, string $source, ?string $remarks): void
    {
        $log = new ProductAvailabilityLog();
        $log->forceFill([
            'product_id' => $product->id,
            'old_availability' => $oldAvail,
            'new_availability' => $newAvail,
            'old_quantity' => $oldQty,
            'new_quantity' => $newQty,
            'source' => $source,
            'remarks' => $remarks,
            'user_id' => auth()->id(),
            'created_at' => now(),
        ])->save();
    }
}
