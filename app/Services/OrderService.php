<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemRevision;
use App\Models\OrderStatusLog;
use App\Models\Retailer;
use App\Models\User;
use App\Notifications\ModificationResponseNotification;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderModifiedNotification;
use App\Notifications\OrderStatusNotification;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /** Allowed status transitions (state machine). */
    public const TRANSITIONS = [
        'pending' => ['confirmed', 'awaiting_retailer_confirmation', 'rejected', 'cancelled'],
        'awaiting_retailer_confirmation' => ['confirmed', 'awaiting_retailer_confirmation', 'cancelled'],
        'confirmed' => ['processing', 'awaiting_retailer_confirmation', 'cancelled'],
        'processing' => ['dispatched', 'cancelled'],
        'dispatched' => ['completed'],
        'completed' => [],
        'rejected' => [],
        'cancelled' => [],
    ];

    /** Transitions the admin may trigger directly from the order screen. */
    public const ADMIN_ACTIONS = [
        'pending' => ['confirmed', 'rejected', 'cancelled'],
        'awaiting_retailer_confirmation' => ['cancelled'],
        'confirmed' => ['processing', 'cancelled'],
        'processing' => ['dispatched', 'cancelled'],
        'dispatched' => ['completed'],
    ];

    /** Statuses in which the admin may still change confirmed quantities. */
    public const MODIFIABLE = ['pending', 'awaiting_retailer_confirmation', 'confirmed'];

    public function __construct(
        protected CartService $cart,
        protected SequenceService $sequences,
        protected StockService $stock,
        protected AuditLogger $audit,
    ) {}

    public function canTransition(Order $order, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$order->status] ?? [], true);
    }

    /**
     * Convert the retailer's cart into an order.
     * Idempotent per (retailer, idempotency key): a repeated submission returns the existing order.
     */
    public function placeFromCart(Retailer $retailer, string $idempotencyKey, ?string $remarks, string $deliveryAddress): Order
    {
        if ($existing = Order::where('retailer_id', $retailer->id)->where('idempotency_key', $idempotencyKey)->first()) {
            return $existing;
        }

        try {
            $order = DB::transaction(function () use ($retailer, $idempotencyKey, $remarks, $deliveryAddress) {
                // Lock the cart row: concurrent submissions from the same retailer serialise here.
                $cart = Cart::where('retailer_id', $retailer->id)->lockForUpdate()->first();

                if ($existing = Order::where('retailer_id', $retailer->id)->where('idempotency_key', $idempotencyKey)->first()) {
                    return $existing;
                }

                $items = $cart?->items()->with(['product.company', 'product.category'])->get() ?? collect();
                if ($items->isEmpty()) {
                    throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
                }

                $errors = [];
                foreach ($items as $item) {
                    if ($error = $this->cart->validateLine($retailer, $item->product, $item->quantity)) {
                        $errors[] = $error;
                    }
                }
                if ($errors) {
                    throw ValidationException::withMessages(['cart' => $errors]);
                }

                $schemes = $this->cart->schemesFor($items->pluck('product'));
                $showPrices = show_prices();

                $order = new Order();
                $order->forceFill([
                    'order_number' => $this->sequences->next(SequenceService::ORDER),
                    'retailer_id' => $retailer->id,
                    'order_date' => now(),
                    'status' => 'pending',
                    'retailer_code' => $retailer->retailer_code,
                    'store_name' => $retailer->store_name,
                    'mobile' => $retailer->mobile,
                    'gst_number' => $retailer->gst_number,
                    'delivery_address' => $deliveryAddress,
                    'city' => $retailer->city,
                    'remarks' => $remarks,
                    'total_items' => $items->count(),
                    'idempotency_key' => $idempotencyKey,
                ])->save();

                foreach ($items as $item) {
                    $p = $item->product;
                    $scheme = $this->cart->pickScheme($schemes, $p);
                    $line = new OrderItem();
                    $line->forceFill([
                        'order_id' => $order->id,
                        'product_id' => $p->id,
                        'company_id' => $p->company_id,
                        'category_id' => $p->category_id,
                        'sku' => $p->sku,
                        'product_name' => $p->name,
                        'company_name' => $p->company->name,
                        'category_name' => $p->category?->name,
                        'generic_name' => $p->generic_name,
                        'strength' => $p->strength,
                        'pack_size' => $p->pack_size,
                        'order_unit' => $p->order_unit,
                        'rate' => $showPrices ? $p->wholesale_rate : null,
                        'gst_rate' => $showPrices ? $p->gst_rate : null,
                        'requested_qty' => $item->quantity,
                        'free_qty' => $scheme?->freeQuantityFor($item->quantity) ?? 0,
                        'scheme_text' => $scheme ? $scheme->label().' — '.$scheme->title : $p->scheme_details,
                    ])->save();
                }

                $this->logStatus($order, null, 'pending', $retailer->user_id, 'Order placed by retailer.');

                $cart->items()->delete();
                $cart->update(['remarks' => null]);

                return $order;
            });
        } catch (QueryException $e) {
            // Unique (retailer_id, idempotency_key) violation from a concurrent duplicate submission.
            if ($existing = Order::where('retailer_id', $retailer->id)->where('idempotency_key', $idempotencyKey)->first()) {
                return $existing;
            }
            throw $e;
        }

        if ($order->wasRecentlyCreated) {
            Notification::send(User::admins()->get(), new NewOrderNotification($order));
        }

        return $order;
    }

    /**
     * Admin-initiated status change.
     */
    public function transition(Order $order, string $to, User $by, ?string $remarks = null): Order
    {
        DB::transaction(function () use (&$order, $to, $by, $remarks) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $this->canTransition($order, $to)) {
                throw ValidationException::withMessages(['status' => "Cannot change an order from \"{$order->statusLabel()}\" to \"".(Order::STATUSES[$to] ?? $to).'".']);
            }
            $from = $order->status;
            $order->load('items');

            if ($to === 'confirmed') {
                foreach ($order->items as $item) {
                    if ($item->confirmed_qty === null) {
                        $item->forceFill(['confirmed_qty' => $item->requested_qty])->save();
                    }
                }
                $this->reserveStock($order);
                $order->confirmed_at = now();
            }
            if (in_array($to, ['cancelled', 'rejected'], true)) {
                $this->releaseStock($order);
            }
            if ($to === 'dispatched') {
                $order->dispatched_at = now();
            }
            if ($to === 'completed') {
                $order->completed_at = now();
            }
            if ($remarks !== null && $remarks !== '') {
                $order->admin_remarks = $remarks;
            }
            $order->status = $to;
            $order->save();

            $this->logStatus($order, $from, $to, $by->id, $remarks);
            $this->audit->log('order_status_changed', 'orders', $order->id, ['status' => $from], ['status' => $to, 'remarks' => $remarks]);
        });

        $order->retailer?->user?->notify(new OrderStatusNotification($order));

        return $order;
    }

    /**
     * Admin changes confirmed quantities. Original requested quantities are never altered.
     * Any difference from the requested quantity is a material change requiring retailer confirmation.
     *
     * @param  array<int,int>  $quantities  order_item_id => confirmed quantity
     */
    public function modify(Order $order, array $quantities, User $by, ?string $remarks = null): Order
    {
        $material = false;

        DB::transaction(function () use (&$order, $quantities, $by, $remarks, &$material) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! in_array($order->status, self::MODIFIABLE, true)) {
                throw ValidationException::withMessages(['status' => 'Quantities can no longer be modified for this order.']);
            }
            $order->load('items');

            // Any previously reserved stock is returned; it is reserved again on confirmation.
            $this->releaseStock($order);

            foreach ($order->items as $item) {
                if (! array_key_exists($item->id, $quantities)) {
                    continue;
                }
                $new = (int) $quantities[$item->id];
                if ($new < 0 || $new > $item->requested_qty) {
                    throw ValidationException::withMessages(['quantities' => "Confirmed quantity for {$item->product_name} must be between 0 and {$item->requested_qty}."]);
                }
                $previous = $item->confirmed_qty;
                if ($previous === null ? $new !== $item->requested_qty : $previous !== $new) {
                    $revision = new OrderItemRevision();
                    $revision->forceFill([
                        'order_id' => $order->id, 'order_item_id' => $item->id, 'requested_qty' => $item->requested_qty,
                        'previous_qty' => $previous, 'new_qty' => $new, 'user_id' => $by->id, 'remarks' => $remarks, 'created_at' => now(),
                    ])->save();
                }
                $item->forceFill(['confirmed_qty' => $new])->save();
            }

            // When nothing differs from the requested quantities the order is simply confirmed.
            $material = $order->items->contains(fn ($i) => (int) $i->confirmed_qty !== (int) $i->requested_qty);
            if ($order->items->every(fn ($i) => (int) $i->confirmed_qty === 0)) {
                throw ValidationException::withMessages(['quantities' => 'At least one product must have a confirmed quantity. Reject or cancel the order instead.']);
            }

            $from = $order->status;
            if ($material) {
                $order->forceFill(['status' => 'awaiting_retailer_confirmation', 'is_modified' => true, 'admin_remarks' => $remarks ?: $order->admin_remarks])->save();
                $this->logStatus($order, $from, 'awaiting_retailer_confirmation', $by->id, $remarks ?: 'Order quantities modified by Max Health Care.');
            } else {
                $this->reserveStock($order);
                $order->forceFill(['status' => 'confirmed', 'confirmed_at' => $order->confirmed_at ?? now(), 'admin_remarks' => $remarks ?: $order->admin_remarks])->save();
                if ($from !== 'confirmed') {
                    $this->logStatus($order, $from, 'confirmed', $by->id, $remarks);
                }
            }

            $this->audit->log('order_modified', 'orders', $order->id, ['status' => $from], [
                'status' => $order->status,
                'confirmed_quantities' => $order->items->pluck('confirmed_qty', 'id')->all(),
                'remarks' => $remarks,
            ]);
        });

        $user = $order->retailer?->user;
        if ($user) {
            $user->notify($material ? new OrderModifiedNotification($order) : new OrderStatusNotification($order));
        }

        return $order;
    }

    /** Retailer accepts or declines admin modifications. */
    public function respondToModification(Order $order, Retailer $retailer, bool $accept, ?string $remarks = null): Order
    {
        DB::transaction(function () use (&$order, $retailer, $accept, $remarks) {
            $order = Order::whereKey($order->id)->where('retailer_id', $retailer->id)->lockForUpdate()->firstOrFail();
            if ($order->status !== 'awaiting_retailer_confirmation') {
                throw ValidationException::withMessages(['status' => 'This order is not awaiting your confirmation.']);
            }
            $order->load('items');
            $to = $accept ? 'confirmed' : 'cancelled';
            if ($accept) {
                $this->reserveStock($order);
                $order->confirmed_at = now();
            }
            $order->status = $to;
            $order->save();
            $this->logStatus($order, 'awaiting_retailer_confirmation', $to, $retailer->user_id,
                ($accept ? 'Retailer accepted the modified quantities.' : 'Retailer declined the modified quantities.').($remarks ? ' '.$remarks : ''));
        });

        Notification::send(User::admins()->get(), new ModificationResponseNotification($order, $accept));

        return $order;
    }

    protected function reserveStock(Order $order): void
    {
        if ($order->stock_reserved) {
            return;
        }
        $quantities = $order->items->filter(fn ($i) => $i->product_id && $i->confirmed_qty > 0)
            ->groupBy('product_id')->map(fn ($g) => $g->sum('confirmed_qty'))->all();
        if ($errors = $this->stock->reserve($quantities, $order->order_number)) {
            throw ValidationException::withMessages(['stock' => array_values($errors)]);
        }
        $order->stock_reserved = true;
        $order->save();
    }

    protected function releaseStock(Order $order): void
    {
        if (! $order->stock_reserved) {
            return;
        }
        $quantities = $order->items->filter(fn ($i) => $i->product_id && $i->confirmed_qty > 0)
            ->groupBy('product_id')->map(fn ($g) => $g->sum('confirmed_qty'))->all();
        $this->stock->release($quantities, $order->order_number);
        $order->stock_reserved = false;
        $order->save();
    }

    protected function logStatus(Order $order, ?string $from, string $to, ?int $userId, ?string $remarks): void
    {
        $log = new OrderStatusLog();
        $log->forceFill([
            'order_id' => $order->id, 'from_status' => $from, 'to_status' => $to,
            'user_id' => $userId, 'remarks' => $remarks, 'created_at' => now(),
        ])->save();
    }
}
