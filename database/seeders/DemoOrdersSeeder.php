<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemRevision;
use App\Models\OrderStatusLog;
use App\Models\Product;
use App\Models\Retailer;
use App\Models\User;
use App\Services\SequenceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * OPTIONAL order history for the demo retailers (local evaluation only):
 *   php artisan db:seed --class=DemoOrdersSeeder
 * Run DemoDataSeeder first (it also calls this). Safe to re-run: each demo order is keyed by
 * its idempotency key and is created only once. No notifications are sent.
 */
class DemoOrdersSeeder extends Seeder
{
    public function run(SequenceService $sequences): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoOrdersSeeder cannot run in production.');

            return;
        }

        $retailer = Retailer::whereHas('user', fn ($q) => $q->where('username', 'demo.retailer'))->first();
        if (! $retailer) {
            $this->command?->warn('Demo retailer not found: run DemoDataSeeder first.');

            return;
        }
        $adminId = User::admins()->value('id');

        // [days ago, final status, [sku => qty], retailer remarks, admin remarks, [sku => confirmed qty when modified]]
        $orders = [
            [58, 'completed', ['DEMO-001' => 10, 'DEMO-003' => 20, 'DEMO-005' => 50, 'DEMO-006' => 15, 'DEMO-014' => 6, 'DEMO-016' => 10], 'Please deliver before noon.', null, []],
            [51, 'completed', ['DEMO-002' => 12, 'DEMO-004' => 20, 'DEMO-009' => 10, 'DEMO-010' => 8, 'DEMO-017' => 25], null, null, []],
            [44, 'completed', ['DEMO-001' => 8, 'DEMO-003' => 15, 'DEMO-007' => 12, 'DEMO-015' => 24, 'DEMO-018' => 30, 'DEMO-019' => 20], null, null, []],
            [37, 'completed', ['DEMO-005' => 60, 'DEMO-006' => 20, 'DEMO-020' => 15, 'DEMO-022' => 10, 'DEMO-024' => 12], null, 'Amoxicillin short supply: 10 strips sent.', ['DEMO-020' => 10]],
            [31, 'cancelled', ['DEMO-033' => 12, 'DEMO-034' => 6, 'DEMO-035' => 12], null, 'Sunscreen available only in limited quantity.', ['DEMO-034' => 2]],
            [26, 'rejected', ['DEMO-012' => 50, 'DEMO-028' => 40], 'Urgent requirement for clinic.', 'Injectables supplied against prescription orders only. Please contact us.', []],
            [21, 'completed', ['DEMO-001' => 12, 'DEMO-003' => 20, 'DEMO-011' => 6, 'DEMO-016' => 10, 'DEMO-021' => 20, 'DEMO-023' => 10, 'DEMO-030' => 8], null, null, []],
            [15, 'dispatched', ['DEMO-005' => 40, 'DEMO-006' => 15, 'DEMO-025' => 6, 'DEMO-027' => 10, 'DEMO-031' => 12], null, 'Sent with the Kharagpur route vehicle.', []],
            [9, 'processing', ['DEMO-001' => 10, 'DEMO-004' => 15, 'DEMO-017' => 20, 'DEMO-032' => 12, 'DEMO-036' => 10, 'DEMO-039' => 50], null, null, []],
            [5, 'confirmed', ['DEMO-002' => 10, 'DEMO-014' => 6, 'DEMO-026' => 48, 'DEMO-029' => 10, 'DEMO-037' => 12], 'Call before delivery.', null, []],
            [2, 'awaiting_retailer_confirmation', ['DEMO-003' => 25, 'DEMO-019' => 20, 'DEMO-038' => 6, 'DEMO-040' => 12], null, 'Protein Powder: only 3 jars in stock this week.', ['DEMO-038' => 3]],
            [0, 'pending', ['DEMO-001' => 15, 'DEMO-005' => 50, 'DEMO-006' => 20, 'DEMO-016' => 10, 'DEMO-041' => 6], 'Weekly stock order.', null, []],
        ];

        $products = Product::withTrashed()->with(['company', 'category'])->where('sku', 'like', 'DEMO-%')->get()->keyBy('sku');
        $created = 0;

        foreach ($orders as $n => [$daysAgo, $status, $lines, $remarks, $adminRemarks, $changes]) {
            $created += (int) $this->createOrder($sequences, $retailer, $adminId, $products, 'demo-seed-'.($n + 1), $daysAgo, $status, $lines, $remarks, $adminRemarks, $changes);
        }

        $created += $this->seedOtherRetailers($sequences, $adminId, $products);

        $this->command?->info("Demo orders: {$created} created.");
    }

    /**
     * Order histories for the extra demo retailers (DemoRetailersSeeder). Products are picked
     * deterministically per retailer; licence-only medicines are included only while that
     * retailer's licence was verified and valid on the order date.
     */
    protected function seedOtherRetailers(SequenceService $sequences, ?int $adminId, Collection $products): int
    {
        // username => list of [days ago, final status]
        $plans = [
            'sharma.medical' => [[55, 'completed'], [40, 'completed'], [27, 'completed'], [12, 'dispatched'], [3, 'confirmed'], [1, 'pending']],
            'maa.tara.pharmacy' => [[50, 'completed'], [33, 'completed'], [18, 'completed'], [8, 'processing'], [0, 'pending']],
            'new.life.medicos' => [[47, 'completed'], [29, 'cancelled'], [14, 'completed'], [4, 'awaiting_retailer_confirmation']],
            'sen.drug.house' => [[57, 'completed'], [42, 'completed'], [30, 'completed'], [20, 'completed'], [10, 'dispatched'], [2, 'pending']],
            'janata.medical' => [[45, 'completed'], [23, 'rejected'], [11, 'completed'], [6, 'confirmed']],
            'lifeline.pharma' => [[38, 'completed'], [16, 'completed'], [7, 'processing'], [1, 'pending']],
            'annapurna.medical' => [[52, 'completed'], [25, 'completed'], [9, 'completed'], [3, 'pending']],
            'bose.pharmacy' => [[48, 'completed'], [30, 'completed'], [10, 'completed'], [2, 'pending']],
            'sri.krishna.medicals' => [[6, 'completed'], [1, 'pending']],
            'city.corner' => [[56, 'completed'], [35, 'completed']],
        ];
        $notes = ['Please deliver before noon.', 'Call before delivery.', 'Weekly stock order.', 'Urgent: running low.', 'Deliver to the back entrance.'];
        $quantities = [5, 6, 10, 12, 15, 20, 24, 25, 30, 40, 50];
        $orderable = $products->filter(fn ($p) => ! $p->trashed() && $p->is_active && $p->availability === 'in_stock')->values();
        $created = 0;

        foreach ($plans as $username => $plan) {
            $retailer = Retailer::whereHas('user', fn ($q) => $q->where('username', $username))->first();
            if (! $retailer) {
                continue;
            }
            mt_srand(crc32($username));   // same products every run, different per retailer
            foreach ($plan as $n => [$daysAgo, $status]) {
                $placedOn = now()->subDays($daysAgo)->startOfDay();
                $licenceOk = $retailer->license_verified && $retailer->drug_license_expiry?->gte($placedOn);
                $pool = $orderable->filter(fn ($p) => $licenceOk || ! $p->requires_drug_license)->values();

                $lines = [];
                $count = mt_rand(3, min(6, $pool->count()));
                while (count($lines) < $count) {
                    $p = $pool[mt_rand(0, $pool->count() - 1)];
                    $fits = array_values(array_filter($quantities, fn ($q) => $q >= $p->min_order_qty && $q <= $p->maxOrderQty()));
                    $lines[$p->sku] = $fits ? $fits[mt_rand(0, count($fits) - 1)] : $p->min_order_qty;
                }

                [$changes, $adminRemarks] = [[], null];
                if (in_array($status, ['cancelled', 'awaiting_retailer_confirmation'], true)) {
                    $sku = array_key_first($lines);
                    $changes = [$sku => max(1, intdiv($lines[$sku], 2))];
                    $adminRemarks = "{$products[$sku]->name}: limited stock, {$changes[$sku]} supplied.";
                } elseif ($status === 'rejected') {
                    $adminRemarks = 'Unable to supply this order this week. Please re-order next week.';
                } elseif ($status === 'dispatched') {
                    $adminRemarks = "Sent with the {$retailer->city} route vehicle.";
                }
                $remarks = mt_rand(1, 3) === 1 ? $notes[mt_rand(0, count($notes) - 1)] : null;

                $created += (int) $this->createOrder($sequences, $retailer, $adminId, $products, 'demo-seed-'.($n + 1), $daysAgo, $status, $lines, $remarks, $adminRemarks, $changes, $retailer->id * 3);
            }
        }
        mt_srand();

        return $created;
    }

    /** Creates one backdated order with its items, revisions and status history. Returns false if it already exists. */
    protected function createOrder(SequenceService $sequences, Retailer $retailer, ?int $adminId, Collection $products, string $key, int $daysAgo, string $status, array $lines, ?string $remarks, ?string $adminRemarks, array $changes, int $minuteOffset = 0): bool
    {
        if (Order::where('retailer_id', $retailer->id)->where('idempotency_key', $key)->exists()) {
            return false;
        }
        $lines = array_filter($lines, fn ($sku) => isset($products[$sku]), ARRAY_FILTER_USE_KEY);
        if (! $lines) {
            return false;
        }

        DB::transaction(function () use ($sequences, $retailer, $adminId, $products, $key, $daysAgo, $status, $lines, $remarks, $adminRemarks, $changes, $minuteOffset) {
            // Placed during working hours, $daysAgo days back (today's order: a couple of hours ago).
            $placed = $daysAgo === 0 ? now()->subHours(2)->subMinutes($minuteOffset)->startOfMinute() : now()->subDays($daysAgo)->setTime(9 + ($daysAgo % 8), ($daysAgo * 7 + $minuteOffset) % 60);
            $steps = $this->timeline($placed, $status, (bool) $changes);
            $last = end($steps)[1];

            $order = new Order();
            $order->forceFill([
                'order_number' => $sequences->next(SequenceService::ORDER),
                'retailer_id' => $retailer->id,
                'order_date' => $placed,
                'status' => $status,
                'retailer_code' => $retailer->retailer_code,
                'store_name' => $retailer->store_name,
                'mobile' => $retailer->mobile,
                'gst_number' => $retailer->gst_number,
                'delivery_address' => collect([$retailer->address, $retailer->city, $retailer->district, $retailer->state.' - '.$retailer->pincode])->filter()->implode(', '),
                'city' => $retailer->city,
                'remarks' => $remarks,
                'admin_remarks' => $adminRemarks,
                'total_items' => count($lines),
                'is_modified' => (bool) $changes,
                'stock_reserved' => in_array($status, ['confirmed', 'processing', 'dispatched', 'completed'], true),
                'idempotency_key' => $key,
                'confirmed_at' => $this->at($steps, 'confirmed'),
                'dispatched_at' => $this->at($steps, 'dispatched'),
                'completed_at' => $this->at($steps, 'completed'),
            ]);
            $order->created_at = $placed;
            $order->updated_at = $last;
            $order->save();

            $confirmedStage = in_array($status, ['pending', 'rejected'], true) ? false : true;
            foreach ($lines as $sku => $qty) {
                $p = $products[$sku];
                $item = new OrderItem();
                $item->forceFill([
                    'order_id' => $order->id,
                    'product_id' => $p->id,
                    'company_id' => $p->company_id,
                    'category_id' => $p->category_id,
                    'sku' => $p->sku,
                    'product_name' => $p->name,
                    'company_name' => $p->company?->name ?? '',
                    'category_name' => $p->category?->name,
                    'generic_name' => $p->generic_name,
                    'strength' => $p->strength,
                    'pack_size' => $p->pack_size,
                    'order_unit' => $p->order_unit,
                    'rate' => $p->wholesale_rate,
                    'gst_rate' => $p->wholesale_rate !== null ? $p->gst_rate : null,
                    'requested_qty' => $qty,
                    'confirmed_qty' => $confirmedStage ? ($changes[$sku] ?? $qty) : null,
                    'free_qty' => 0,
                    'scheme_text' => $p->scheme_details,
                ]);
                $item->created_at = $item->updated_at = $placed;
                $item->save();

                if (isset($changes[$sku])) {
                    $rev = new OrderItemRevision();
                    $rev->forceFill([
                        'order_id' => $order->id, 'order_item_id' => $item->id, 'requested_qty' => $qty,
                        'previous_qty' => null, 'new_qty' => $changes[$sku], 'user_id' => $adminId,
                        'remarks' => $adminRemarks, 'created_at' => $steps[1][1],
                    ])->save();
                }
            }

            $from = null;
            foreach ($steps as [$to, $at, $byRetailer, $note]) {
                $log = new OrderStatusLog();
                $log->forceFill([
                    'order_id' => $order->id, 'from_status' => $from, 'to_status' => $to,
                    'user_id' => $byRetailer ? $retailer->user_id : $adminId,
                    // Admin's explanation goes on the step it explains: the modification, or the final admin action.
                    'remarks' => $note ?? (! $byRetailer && ($to === 'awaiting_retailer_confirmation' || ($to === $status && ! $changes)) ? $adminRemarks : null),
                    'created_at' => $at,
                ])->save();
                $from = $to;
            }
        });

        return true;
    }

    /**
     * Status history ending in $final: list of [status, time, by retailer?, remarks].
     *
     * @return array<int, array{0:string,1:Carbon,2:bool,3:?string}>
     */
    protected function timeline(Carbon $placed, string $final, bool $modified): array
    {
        $steps = [['pending', $placed->copy(), true, 'Order placed by retailer.']];
        $t = $placed->copy();
        $add = function (string $to, int $hours, bool $byRetailer = false, ?string $note = null) use (&$steps, &$t) {
            $t = $t->copy()->addHours($hours);
            $steps[] = [$to, $t, $byRetailer, $note];
        };

        if ($final === 'pending') {
            return $steps;
        }
        if ($final === 'rejected') {
            $add('rejected', 3);

            return $steps;
        }
        if ($modified) {
            $add('awaiting_retailer_confirmation', 2, false, null);
            if ($final === 'awaiting_retailer_confirmation') {
                return $steps;
            }
            if ($final === 'cancelled') {
                $add('cancelled', 5, true, 'Retailer declined the modified quantities.');

                return $steps;
            }
            $add('confirmed', 4, true, 'Retailer accepted the modified quantities.');
        } else {
            $add('confirmed', 3);
        }
        if ($final === 'confirmed') {
            return $steps;
        }
        $add('processing', 20);
        if ($final === 'processing') {
            return $steps;
        }
        $add('dispatched', 24);
        if ($final === 'dispatched') {
            return $steps;
        }
        $add('completed', 48, false, 'Delivered.');

        return $steps;
    }

    protected function at(array $steps, string $status): ?Carbon
    {
        foreach ($steps as [$to, $at]) {
            if ($to === $status) {
                return $at;
            }
        }

        return null;
    }
}
