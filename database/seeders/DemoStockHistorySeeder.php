<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductAvailabilityLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * OPTIONAL stock history for the demo catalogue (local evaluation only):
 *   php artisan db:seed --class=DemoStockHistorySeeder
 * Run after the demo orders (DemoDataSeeder calls it last).
 *
 * - Every demo product gets an opening "import" entry ~60 days ago, plus a few stock-outs/restocks.
 * - The 10 most-ordered in-stock demo products switch to quantity tracking. Their history is built
 *   from the demo orders: opening stock, fortnightly stock receipts, and reservations by every
 *   confirmed demo order, ending at a physical-count correction.
 * Re-running adds nothing once demo stock history exists.
 */
class DemoStockHistorySeeder extends Seeder
{
    protected const TRACKED = 10;

    protected ?int $adminId = null;

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoStockHistorySeeder cannot run in production.');

            return;
        }

        $products = Product::where('sku', 'like', 'DEMO-%')->orderBy('sku')->get();
        if ($products->isEmpty() || ProductAvailabilityLog::whereIn('product_id', $products->pluck('id'))->exists()) {
            $this->command?->info('Demo stock history: none created (already present or no demo products).');

            return;
        }
        $this->adminId = User::admins()->value('id');
        $start = now()->subDays(60)->setTime(10, 0);
        $reserved = ['confirmed', 'processing', 'dispatched', 'completed'];

        // Most-ordered in-stock products (by confirmed order lines) become quantity-tracked.
        $usage = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', $reserved)->whereIn('order_items.product_id', $products->pluck('id'))
            ->selectRaw('order_items.product_id, COUNT(*) as n')->groupBy('order_items.product_id')
            ->orderByDesc('n')->orderBy('order_items.product_id')->pluck('n', 'product_id');
        $tracked = $products->where('availability', 'in_stock')->filter(fn ($p) => isset($usage[$p->id]))
            ->sortByDesc(fn ($p) => $usage[$p->id])->take(self::TRACKED)->keyBy('id');

        // Quantity still requested by open orders, so the demo leaves enough stock to confirm them.
        $open = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', ['pending', 'awaiting_retailer_confirmation'])->whereIn('order_items.product_id', $tracked->keys())
            ->selectRaw('order_items.product_id, SUM(COALESCE(order_items.confirmed_qty, order_items.requested_qty)) as q')
            ->groupBy('order_items.product_id')->pluck('q', 'product_id');
        // One product without open orders is left deliberately low.
        $lowId = $tracked->keys()->reverse()->first(fn ($id) => ! isset($open[$id]));

        mt_srand(crc32('demo-stock-history'));
        $count = 0;

        DB::transaction(function () use ($products, $tracked, $open, $lowId, $start, $reserved, &$count) {
            foreach ($products as $p) {
                if (isset($tracked[$p->id])) {
                    $count += $this->trackedHistory($p, $start, $reserved, (int) ($open[$p->id] ?? 0), $p->id === $lowId);
                } else {
                    $count += $this->availabilityHistory($p, $start);
                }
            }
        });
        mt_srand();

        $this->command?->info("Demo stock history: {$count} entries; {$tracked->count()} products now track quantity.");
    }

    /** Opening stock, PO receipts and order reservations for a tracked product; returns entries written. */
    protected function trackedHistory(Product $p, Carbon $start, array $reserved, int $openQty, bool $low): int
    {
        $events = [];   // [time, +/- qty, source, remarks]

        // Stock received roughly every two weeks.
        for ($day = 50 - mt_rand(0, 6); $day > 3; $day -= 14 + mt_rand(-2, 2)) {
            $events[] = [now()->subDays($day)->setTime(15, 0), 50 * mt_rand(2, 8), 'manual', 'Stock received from distributor'];
        }
        foreach (Order::whereIn('status', $reserved)->whereNotNull('confirmed_at')
            ->whereHas('items', fn ($q) => $q->where('product_id', $p->id))->with('items')->get() as $order) {
            $qty = (int) $order->items->where('product_id', $p->id)->sum('confirmed_qty');
            if ($qty > 0) {
                $events[] = [$order->confirmed_at->copy(), -$qty, 'order', "Reserved for {$order->order_number}"];
            }
        }
        usort($events, fn ($a, $b) => $a[0] <=> $b[0]);

        // Opening stock just large enough that the balance never goes negative, plus a buffer.
        $running = 0;
        $lowest = 0;
        foreach ($events as $e) {
            $running += $e[1];
            $lowest = min($lowest, $running);
        }
        $qty = -$lowest + 20 * mt_rand(3, 10);

        $written = 0;
        $avail = 'in_stock';
        $this->log($p, null, 'in_stock', null, $qty, 'import', 'Opening stock from stock sheet', $start);
        $written++;
        foreach ($events as [$at, $delta, $source, $remarks]) {
            $old = $qty;
            $qty += $delta;
            $newAvail = $qty === 0 ? 'out_of_stock' : 'in_stock';
            $this->log($p, $avail, $newAvail, $old, $qty, $source, $remarks, $at);
            $avail = $newAvail;
            $written++;
        }

        // Physical count yesterday sets the final, current quantity.
        $target = $low ? 18 : max($openQty + 20 * mt_rand(5, 20), 100);
        if ($target !== $qty) {
            $this->log($p, $avail, 'in_stock', $qty, $target, 'manual', $target < $qty ? 'Physical stock count: breakage / short expiry written off' : 'Physical stock count correction', now()->subDay()->setTime(18, 0));
            $written++;
        }
        $p->forceFill(['track_quantity' => true, 'available_quantity' => $target, 'availability' => 'in_stock'])->save();

        return $written;
    }

    /** Opening entry plus occasional stock-out/restock, ending at the product's current availability. */
    protected function availabilityHistory(Product $p, Carbon $start): int
    {
        $current = $p->availability;
        $n = (int) substr($p->sku, -3);

        if ($current === 'coming_soon') {
            $this->log($p, null, 'coming_soon', null, null, 'import', 'Added to catalogue ahead of launch', $start);

            return 1;
        }
        if ($current === 'out_of_stock') {
            $this->log($p, null, 'in_stock', null, null, 'import', 'Initial catalogue import', $start);
            $this->log($p, 'in_stock', 'out_of_stock', null, null, 'manual', 'Supplier stock-out: awaiting fresh batch', now()->subDays(9)->setTime(12, 15));

            return 2;
        }

        $this->log($p, null, $current, null, null, 'import', 'Initial catalogue import', $start);
        // Every fourth product had a short stock-out, restocked in a bulk update.
        if ($n % 4 === 2) {
            $outDay = 45 - ($n % 30);
            $this->log($p, 'in_stock', 'out_of_stock', null, null, 'manual', 'Temporarily out of stock', now()->subDays($outDay)->setTime(11, 0));
            $this->log($p, 'out_of_stock', 'in_stock', null, null, 'bulk', 'Restocked: bulk availability update', now()->subDays($outDay - 4)->setTime(16, 30));

            return 3;
        }

        return 1;
    }

    protected function log(Product $p, ?string $oldAvail, string $newAvail, ?int $oldQty, ?int $newQty, string $source, string $remarks, Carbon $at): void
    {
        (new ProductAvailabilityLog())->forceFill([
            'product_id' => $p->id, 'old_availability' => $oldAvail, 'new_availability' => $newAvail,
            'old_quantity' => $oldQty, 'new_quantity' => $newQty, 'source' => $source,
            'remarks' => $remarks, 'user_id' => $this->adminId, 'created_at' => $at,
        ])->save();
    }
}
